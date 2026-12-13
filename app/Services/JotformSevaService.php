<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class JotformSevaService
{
    public function __construct(private array $config) {}

    public function getFormConfig(string $sevaType): array
    {
        $forms = $this->config['forms'] ?? [];
        if (!isset($forms[$sevaType])) {
            throw new InvalidArgumentException("Unknown Jotform seva type: {$sevaType}");
        }
        return $forms[$sevaType];
    }

    /**
     * Build ordered sponsor rows (up to max_rows) for UI preview and Jotform prefill.
     * Places "Self" / "Myself" first in Row 1; falls back to the logged-in user if family_members is empty.
     */
    public function buildSponsorRows(array $user, array $familyMembers, string $sevaType = 'upcoming_event'): array
    {
        $formCfg   = $this->getFormConfig($sevaType);
        $maxRows   = (int) ($formCfg['prefill_fields']['family_table_max_rows'] ?? 5);
        $selfRows  = [];
        $otherRows = [];

        foreach ($familyMembers as $m) {
            $row = [
                'gothra'       => trim((string) ($m['gothra'] ?? $user['gothra'] ?? '')),
                'star'         => trim((string) ($m['birth_star'] ?? '')),
                'rashi'        => trim((string) ($m['rashi'] ?? '')),
                'name'         => trim((string) ($m['member_name'] ?? '')),
                'relationship' => trim((string) ($m['relationship'] ?? '')),
            ];

            $relLower = strtolower($row['relationship']);
            if ($relLower === 'self' || $relLower === 'myself') {
                $selfRows[] = $row;
            } else {
                $otherRows[] = $row;
            }
        }

        $ordered = array_merge($selfRows, $otherRows);

        if (empty($ordered)) {
            $fullName = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
            if ($fullName !== '') {
                $ordered[] = [
                    'gothra'       => trim((string) ($user['gothra'] ?? '')),
                    'star'         => '',
                    'rashi'        => '',
                    'name'         => $fullName,
                    'relationship' => 'Self',
                ];
            }
        }

        return array_slice($ordered, 0, $maxRows);
    }

    /**
     * Build the Jotform embed URL pre-populated with user contact info,
     * family/sponsor details (table, textarea, or indexed), and HMAC-signed portal identity fields.
     */
    public function buildPrefillUrl(array $user, array $familyMembers, string $sevaType = 'upcoming_event'): string
    {
        $formCfg = $this->getFormConfig($sevaType);
        $baseUrl = rtrim((string) $formCfg['url'], '?');
        $map     = $formCfg['prefill_fields'];

        $userId      = (int) $user['id'];
        $ts          = (string) time();
        $sig         = $this->signUser($userId, $ts);
        $sponsorRows = $this->buildSponsorRows($user, $familyMembers, $sevaType);

        $params = [
            $map['first_name']        => (string) ($user['first_name'] ?? ''),
            $map['last_name']         => (string) ($user['last_name'] ?? ''),
            $map['email']             => (string) ($user['email'] ?? ''),
            $map['phone']             => (string) ($user['phone'] ?? ''),
            $map['hidden_portal_uid'] => (string) $userId,
            $map['hidden_portal_ts']  => $ts,
            $map['hidden_portal_sig'] => $sig,
        ];

        if (!empty($map['hidden_seva_type'])) {
            $params[$map['hidden_seva_type']] = $sevaType;
        }

        $primaryField = (string) ($map['primary_nakshatra'] ?? '');
        if ($primaryField !== '' && !empty($sponsorRows[0]['star'])) {
            $params[$primaryField] = $sponsorRows[0]['star'];
        }

        $familyMode = (string) ($map['family_mode'] ?? 'table');

        if ($familyMode === 'textarea') {
            $textareaField = (string) ($map['family_textarea_field'] ?? 'familyDetails');
            $formatted     = $this->formatSponsorRowsText($sponsorRows);
            if ($textareaField !== '' && $formatted !== '') {
                $params[$textareaField] = $formatted;
            }
        } elseif ($familyMode === 'indexed' && !empty($map['family_indexed_map'])) {
            $imap = $map['family_indexed_map'];
            foreach ($sponsorRows as $idx => $row) {
                $i = (string) ($idx + 1);
                foreach (['name', 'relationship', 'star', 'rashi', 'gothra'] as $col) {
                    if (!empty($imap[$col]) && trim((string) ($row[$col] ?? '')) !== '') {
                        $key          = str_replace('{i}', $i, (string) $imap[$col]);
                        $params[$key] = trim((string) $row[$col]);
                    }
                }
            }
        } else {
            // Default: Input Table mode (e.g. q16_sevaSponsor16[0][1]=Ashwini)
            $tableField = (string) ($map['family_table_field'] ?? 'sevaSponsor');
            $tableQid   = trim((string) ($map['family_table_qid'] ?? ''));
            $tableKey   = $tableQid !== '' ? "q{$tableQid}_{$tableField}" : $tableField;
            $cols       = $map['family_table_cols'] ?? [
                'gothra'       => 0,
                'star'         => 1,
                'rashi'        => 2,
                'name'         => 3,
                'relationship' => 4,
            ];

            foreach ($sponsorRows as $rowIndex => $row) {
                foreach ($cols as $key => $colIndex) {
                    $val = trim((string) ($row[$key] ?? ''));
                    if ($val !== '') {
                        $params["{$tableKey}[{$rowIndex}][{$colIndex}]"] = $val;
                    }
                }
            }
        }

        $filtered = array_filter($params, static fn($v): bool => $v !== '');

        // Keep square brackets literal so Jotform's Input Table / compound field parser reads them
        $pairs = [];
        foreach ($filtered as $k => $v) {
            $encodedKey = str_replace(['%5B', '%5D'], ['[', ']'], rawurlencode((string) $k));
            $pairs[]    = $encodedKey . '=' . rawurlencode((string) $v);
        }

        return $baseUrl . '?' . implode('&', $pairs);
    }

    public function formatSponsorRowsText(array $rows): string
    {
        $lines = [];
        $num   = 1;

        foreach ($rows as $row) {
            $name   = trim((string) ($row['name'] ?? ''));
            $star   = trim((string) ($row['star'] ?? ''));
            $rashi  = trim((string) ($row['rashi'] ?? ''));
            $gothra = trim((string) ($row['gothra'] ?? ''));
            $rel    = trim((string) ($row['relationship'] ?? ''));

            if ($name === '' && $star === '' && $rashi === '' && $gothra === '' && $rel === '') {
                continue;
            }

            $parts = [];
            $label = $name !== '' ? $name : 'Sponsor ' . $num;
            if ($rel !== '') {
                $label .= " ({$rel})";
            }
            $parts[] = $label;
            if ($star !== '') {
                $parts[] = "Star: {$star}";
            }
            if ($rashi !== '') {
                $parts[] = "Rashi: {$rashi}";
            }
            if ($gothra !== '') {
                $parts[] = "Gothra: {$gothra}";
            }

            $lines[] = "{$num}) " . implode(' | ', $parts);
            $num++;
        }

        return implode("\n", $lines);
    }

    public function signUser(int $userId, string $timestamp): string
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');
        return hash_hmac('sha256', "{$userId}|{$timestamp}", $secret);
    }

    public function verifySignature(int $userId, string $timestamp, string $signature, int $maxAgeSeconds = 14400): bool
    {
        if ($userId <= 0 || $timestamp === '' || $signature === '') {
            return false;
        }
        if (abs(time() - (int) $timestamp) > $maxAgeSeconds) {
            return false;
        }
        return hash_equals($this->signUser($userId, $timestamp), $signature);
    }

    /**
     * Parse incoming Jotform Webhook (multipart/form-data with rawRequest JSON)
     * OR Thank You "Redirect with HTTP POST" ($_POST array).
     */
    public function parseSubmissionPayload(array $post, ?string $forcedSevaType = null): ?array
    {
        $submissionId = trim((string) ($post['submissionID'] ?? $post['submission_id'] ?? ''));
        $raw          = [];

        if (!empty($post['rawRequest']) && is_string($post['rawRequest'])) {
            $decoded = json_decode($post['rawRequest'], true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        } else {
            $raw = $post;
        }

        if ($submissionId === '') {
            $submissionId = trim((string) ($raw['submission_id'] ?? $raw['submissionID'] ?? ''));
        }
        if ($submissionId === '') {
            return null;
        }

        $flat     = $this->stripQuestionPrefixes($raw);
        $sevaType = $this->resolveSevaType($forcedSevaType, $post, $flat);
        $formCfg  = $this->getFormConfig($sevaType);
        $pf       = $formCfg['prefill_fields'];
        $rf       = $formCfg['response_fields'];

        $portalUid = (int) ($this->lookup($flat, (string) $pf['hidden_portal_uid']) ?? 0);
        $portalTs  = (string) ($this->lookup($flat, (string) $pf['hidden_portal_ts']) ?? '');
        $portalSig = (string) ($this->lookup($flat, (string) $pf['hidden_portal_sig']) ?? '');
        $email     = trim((string) ($this->lookup($flat, (string) $pf['email']) ?? $this->lookup($flat, 'email') ?? ''));

        $paymentKey  = (string) ($rf['payment_product_field'] ?? 'myProducts');
        $paymentData = $this->findPaymentBlock($flat, $paymentKey);

        $transactionId = $this->extractTransactionId($paymentData, $flat);
        $sevaItems     = $this->extractSevaItems($paymentData, $flat, (array) ($rf['service_list_fields'] ?? []));
        $totalAmount   = $this->extractTotalAmount($paymentData, $sevaItems);
        $currency      = strtoupper((string) ($paymentData['currency'] ?? 'USD'));

        $eventField = (string) ($rf['event_name_field'] ?? 'eventName');
        $eventName  = trim((string) ($this->lookup($flat, $eventField) ?? ''));
        if ($eventName === '') {
            $eventName = (string) ($rf['default_event_name'] ?? $formCfg['label']);
        }

        // Extract family / sponsor snapshot from table or textarea
        $sponsorRows = $this->extractSponsorTableRows($flat, $pf);
        $familySnap  = $this->formatSponsorRowsText($sponsorRows);
        if ($familySnap === '' && !empty($pf['family_textarea_field'])) {
            $familySnap = trim((string) ($this->lookup($flat, (string) $pf['family_textarea_field']) ?? ''));
        }

        $summaryLines = array_map(
            static fn(array $item): string => $item['name']
                . ($item['quantity'] > 1 ? " (x{$item['quantity']})" : '')
                . ($item['amount'] > 0 ? ' - $' . number_format((float) $item['amount'], 2) : ''),
            $sevaItems
        );

        // If a request-only form has no payment widget and $0 total, mark Completed on submission (or Pending if preferred)
        $paymentStatus = ($transactionId !== '' || $totalAmount > 0) ? 'Completed' : 'Completed';

        return [
            'seva_type'               => $sevaType,
            'submission_id'           => $submissionId,
            'portal_uid'              => $portalUid,
            'portal_ts'               => $portalTs,
            'portal_sig'              => $portalSig,
            'email'                   => $email,
            'transaction_id'          => $transactionId,
            'event_name'              => $eventName,
            'seva_items'              => $sevaItems,
            'selected_sevas_json'     => json_encode($sevaItems, JSON_UNESCAPED_UNICODE),
            'selected_sevas_summary'  => !empty($summaryLines) ? implode('; ', $summaryLines) : $formCfg['label'] . ' Submission',
            'total_amount'            => $totalAmount,
            'currency'                => $currency,
            'payment_status'          => $paymentStatus,
            'sponsor_rows'            => $sponsorRows,
            'family_details_snapshot' => $familySnap,
            'raw_payload'             => json_encode($raw, JSON_UNESCAPED_UNICODE),
        ];
    }

    private function resolveSevaType(?string $forcedType, array $post, array $flat): string
    {
        $forms = $this->config['forms'] ?? [];

        if ($forcedType !== null && isset($forms[$forcedType])) {
            return $forcedType;
        }

        $hiddenVal = trim((string) ($this->lookup($flat, 'portalSevaType') ?? ''));
        if ($hiddenVal !== '' && isset($forms[$hiddenVal])) {
            return $hiddenVal;
        }

        $incomingFormId = trim((string) ($post['formID'] ?? $flat['formID'] ?? ''));
        if ($incomingFormId !== '') {
            foreach ($forms as $type => $cfg) {
                if ((string) ($cfg['form_id'] ?? '') === $incomingFormId) {
                    return (string) $type;
                }
            }
        }

        return 'upcoming_event';
    }

    private function lookup(array $flat, string $key): mixed
    {
        if ($key === '') {
            return null;
        }
        if (array_key_exists($key, $flat)) {
            return $flat[$key];
        }
        $lower = strtolower($key);
        return $flat[$lower] ?? null;
    }

    private function extractSponsorTableRows(array $flat, array $pf): array
    {
        $tableField = (string) ($pf['family_table_field'] ?? 'sevaSponsor');
        $cols       = $pf['family_table_cols'] ?? [
            'gothra'       => 0,
            'star'         => 1,
            'rashi'        => 2,
            'name'         => 3,
            'relationship' => 4,
        ];

        $matrix = $this->lookup($flat, $tableField);
        if (!is_array($matrix)) {
            $matrix = null;
            foreach ($flat as $val) {
                if (is_array($val) && isset($val[0]) && is_array($val[0]) && count($val[0]) >= 3) {
                    $matrix = $val;
                    break;
                }
            }
        }

        if (!is_array($matrix)) {
            return [];
        }

        $rows = [];
        foreach ($matrix as $rowVals) {
            if (!is_array($rowVals)) {
                continue;
            }
            $indexed = array_values($rowVals);
            $row     = [
                'gothra'       => trim((string) ($rowVals[$cols['gothra']] ?? $rowVals['Gothra'] ?? $indexed[$cols['gothra']] ?? '')),
                'star'         => trim((string) ($rowVals[$cols['star']] ?? $rowVals['Star'] ?? $indexed[$cols['star']] ?? '')),
                'rashi'        => trim((string) ($rowVals[$cols['rashi']] ?? $rowVals['Rashi'] ?? $indexed[$cols['rashi']] ?? '')),
                'name'         => trim((string) ($rowVals[$cols['name']] ?? $rowVals['Name'] ?? $indexed[$cols['name']] ?? '')),
                'relationship' => trim((string) ($rowVals[$cols['relationship']] ?? $rowVals['Relationship'] ?? $indexed[$cols['relationship']] ?? '')),
            ];

            if (implode('', $row) !== '') {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function stripQuestionPrefixes(array $raw): array
    {
        $out = [];
        foreach ($raw as $key => $value) {
            $strKey                    = (string) $key;
            $clean                     = (string) preg_replace('/^q\d+_/', '', $strKey);
            $out[$strKey]              = $value;
            $out[strtolower($strKey)]  = $value;
            $out[$clean]               = $value;
            $out[strtolower($clean)]   = $value;
        }
        return $out;
    }

    private function findPaymentBlock(array $flat, string $preferredKey): array
    {
        $candidate = $this->lookup($flat, $preferredKey);
        if (is_array($candidate)) {
            return $candidate;
        }
        foreach ($flat as $val) {
            if (is_array($val) && (isset($val['paymentArray']) || isset($val['transactionid']) || isset($val['total']))) {
                return $val;
            }
        }
        return [];
    }

    private function extractTransactionId(array $paymentData, array $flat): string
    {
        if (!empty($paymentData['paymentArray']) && is_string($paymentData['paymentArray'])) {
            $pa = json_decode($paymentData['paymentArray'], true);
            if (is_array($pa)) {
                foreach (['transactionid', 'transactionId', 'transaction_id', 'paymentId', 'chargeId'] as $k) {
                    if (!empty($pa[$k])) {
                        return (string) $pa[$k];
                    }
                }
            }
        }

        foreach (['transactionid', 'transactionId', 'transaction_id', 'payment_id'] as $k) {
            if (!empty($paymentData[$k])) {
                return (string) $paymentData[$k];
            }
            $flatVal = $this->lookup($flat, $k);
            if (!empty($flatVal) && is_scalar($flatVal)) {
                return (string) $flatVal;
            }
        }

        return '';
    }

    private function extractSevaItems(array $paymentData, array $flat, array $fallbackServiceFields): array
    {
        $items = [];

        // Case 1: paymentArray JSON string (standard webhook format)
        if (!empty($paymentData['paymentArray']) && is_string($paymentData['paymentArray'])) {
            $pa = json_decode($paymentData['paymentArray'], true);
            if (is_array($pa) && !empty($pa['product']) && is_array($pa['product'])) {
                foreach ($pa['product'] as $line) {
                    $items[] = $this->parseProductLine((string) $line);
                }
                return $items;
            }
        }

        // Case 2: Direct "product" key (JSON-encoded array string or array, e.g. from Redirect with HTTP POST)
        if (!empty($paymentData['product'])) {
            $products = is_string($paymentData['product'])
                ? json_decode($paymentData['product'], true)
                : $paymentData['product'];

            if (is_array($products)) {
                foreach ($products as $line) {
                    if (is_string($line) && trim($line) !== '') {
                        $items[] = $this->parseProductLine($line);
                    }
                }
                if (!empty($items)) {
                    return $items;
                }
            } elseif (is_string($paymentData['product']) && trim($paymentData['product']) !== '') {
                $items[] = $this->parseProductLine($paymentData['product']);
                return $items;
            }
        }

        // Case 3: Numeric-indexed product strings
        foreach ($paymentData as $k => $val) {
            if ((is_int($k) || ctype_digit((string) $k)) && is_string($val) && trim($val) !== '') {
                $items[] = $this->parseProductLine($val);
            }
        }

        if (!empty($items)) {
            return $items;
        }

        // Case 4: Fallback for non-payment / checkbox / multi-select pooja forms
        foreach ($fallbackServiceFields as $fieldKey) {
            $val = $this->lookup($flat, (string) $fieldKey);
            if (is_array($val)) {
                foreach ($val as $entry) {
                    if (is_string($entry) && trim($entry) !== '') {
                        $items[] = $this->parseProductLine($entry);
                    }
                }
            } elseif (is_string($val) && trim($val) !== '') {
                $items[] = $this->parseProductLine($val);
            }
        }

        return $items;
    }

    private function parseProductLine(string $line): array
    {
        $amount = 0.0;
        $qty    = 1;

        if (preg_match('/Amount:\s*\$?([0-9]+(?:\.[0-9]{1,2})?)/i', $line, $m)) {
            $amount = (float) $m[1];
        } elseif (preg_match('/\$\s*([0-9]+(?:\.[0-9]{1,2})?)/', $line, $m)) {
            $amount = (float) $m[1];
        }

        if (preg_match('/Quantity:\s*(\d+)/i', $line, $m)) {
            $qty = max(1, (int) $m[1]);
        }

        $name = trim((string) preg_replace('/\s*\(Amount:.*\)$/i', '', $line));

        return [
            'name'     => $name !== '' ? $name : trim($line),
            'quantity' => $qty,
            'amount'   => $amount,
        ];
    }

    private function extractTotalAmount(array $paymentData, array $sevaItems): float
    {
        if (!empty($paymentData['paymentArray']) && is_string($paymentData['paymentArray'])) {
            $pa = json_decode($paymentData['paymentArray'], true);
            if (is_array($pa) && isset($pa['total']) && is_numeric($pa['total'])) {
                return (float) $pa['total'];
            }
        }

        foreach (['total', 'amount', 'price'] as $k) {
            if (isset($paymentData[$k]) && is_numeric($paymentData[$k])) {
                return (float) $paymentData[$k];
            }
        }

        $sum = 0.0;
        foreach ($sevaItems as $item) {
            $sum += (float) $item['amount'] * max(1, (int) $item['quantity']);
        }
        return $sum;
    }
}