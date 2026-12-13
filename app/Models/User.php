<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class User
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, first_name, last_name, email, phone, street_address, city, state, zip_code,role,
                    password_hash, email_verified_at, terms_accepted_at, status, last_login_at, created_at, updated_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, first_name, last_name, email, phone, street_address, city, state, zip_code,role,
                    password_hash, email_verified_at, terms_accepted_at, status, last_login_at, created_at, updated_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (
                first_name, last_name, email, phone, street_address, city, state, zip_code,
                password_hash, email_verified_at, terms_accepted_at, status, created_at, updated_at
             ) VALUES (
                :first_name, :last_name, :email, :phone, :street_address, :city, :state, :zip_code,
                :password_hash, :email_verified_at, :terms_accepted_at, :status, :created_at, :updated_at
             )'
        );
        $stmt->execute([
            ':first_name' => $data['first_name'],
            ':last_name' => $data['last_name'],
            ':email' => strtolower(trim($data['email'])),
            ':phone' => $data['phone'],
            ':street_address' => $data['street_address'] ?? null,
            ':city' => $data['city'] ?? null,
            ':state' => $data['state'] ?? null,
            ':zip_code' => $data['zip_code'] ?? null,
            ':password_hash' => $data['password_hash'] ?? null,
            ':email_verified_at' => $data['email_verified_at'] ?? null,
            ':terms_accepted_at' => $data['terms_accepted_at'] ?? $now,
            ':status' => 'active',
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET first_name = :first_name,
                 last_name = :last_name,
                 phone = :phone,
                 street_address = :street_address,
                 city = :city,
                 state = :state,
                 zip_code = :zip_code,
                 updated_at = :updated_at
             WHERE id = :id'
        );

        return $stmt->execute([
            ':first_name' => $data['first_name'],
            ':last_name' => $data['last_name'],
            ':phone' => $data['phone'],
            ':street_address' => $data['street_address'] ?? null,
            ':city' => $data['city'] ?? null,
            ':state' => $data['state'] ?? null,
            ':zip_code' => $data['zip_code'] ?? null,
            ':updated_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $userId,
        ]);
    }

    public function updatePassword(int $userId, string $passwordHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 updated_at = :updated_at
             WHERE id = :id'
        );

        return $stmt->execute([
            ':password_hash' => $passwordHash,
            ':updated_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $userId,
        ]);
    }

    public function markEmailVerified(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users
             SET email_verified_at = COALESCE(email_verified_at, :now),
                 updated_at = :now
             WHERE id = :id'
        );
        $stmt->execute([
            ':now' => gmdate('Y-m-d H:i:s'),
            ':id' => $userId,
        ]);
    }

    public function touchLastLogin(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET last_login_at = :now WHERE id = :id'
        );
        $stmt->execute([
            ':now' => gmdate('Y-m-d H:i:s'),
            ':id' => $userId,
        ]);
    }
}
