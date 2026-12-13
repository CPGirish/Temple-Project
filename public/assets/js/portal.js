(function () {
    'use strict';

    // 1. Accessible Show/Hide Password Toggles
    document.querySelectorAll('.toggle-pw').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-target');
            var input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            var showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            btn.textContent = showing ? 'Show' : 'Hide';
            btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
            btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
        });
    });

    // 2. Client-side Password Match & Length Validation on Register / Reset Forms
    document.querySelectorAll('form[data-validate-registration], form[data-validate-reset]').forEach(function (form) {
        var pw = form.querySelector('input[name="password"]');
        var confirmPw = form.querySelector('input[name="confirm_password"]');
        if (!pw || !confirmPw) return;

        var clearValidity = function () {
            confirmPw.setCustomValidity('');
            pw.setCustomValidity('');
        };

        pw.addEventListener('input', clearValidity);
        confirmPw.addEventListener('input', clearValidity);

        form.addEventListener('submit', function (event) {
            clearValidity();
            if (pw.value.length < 12) {
                pw.setCustomValidity('Password must be at least 12 characters long.');
                pw.reportValidity();
                event.preventDefault();
                return;
            }
            if (pw.value !== confirmPw.value) {
                confirmPw.setCustomValidity('Confirm Password must match Password.');
                confirmPw.reportValidity();
                event.preventDefault();
            }
        });
    });

    // 3. Family Member Removal Confirmation
    document.querySelectorAll('form[data-confirm-remove]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var name = form.getAttribute('data-confirm-remove') || 'this family member';
            if (!window.confirm('Remove ' + name + ' from your family list?')) {
                event.preventDefault();
            }
        });
    });

    // 4. Book Seva: Live Search, Category Filter (Retaining Selections), & Instant Review Panel
    var sevaGrid = document.getElementById('sevaGrid');
    if (sevaGrid) {
        var searchInput = document.getElementById('sevaSearch');
        var categorySelect = document.getElementById('sevaCategory');
        var countEl = document.getElementById('selectionCount');
        var reviewBtn = document.getElementById('reviewSeva');
        var emptyEl = document.getElementById('sevaEmptyState');
        var reviewBox = document.getElementById('bookingReview');
        var reviewList = document.getElementById('bookingReviewList');
        var tiles = Array.prototype.slice.call(sevaGrid.querySelectorAll('.sevaTile'));

        var updateSelectionState = function () {
            var checkedInputs = [];
            tiles.forEach(function (tile) {
                var cb = tile.querySelector('input[type="checkbox"]');
                if (!cb) return;
                tile.classList.toggle('chosen', cb.checked);
                if (cb.checked) {
                    checkedInputs.push(cb);
                }
            });

            if (countEl) {
                countEl.textContent = checkedInputs.length + ' selected';
            }
            if (reviewBtn) {
                reviewBtn.disabled = checkedInputs.length === 0;
            }
            if (checkedInputs.length === 0 && reviewBox) {
                reviewBox.hidden = true;
            }
        };

        var applyFilters = function () {
            var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
            var cat = categorySelect ? categorySelect.value : 'All';
            var visibleCount = 0;

            tiles.forEach(function (tile) {
                var tileCat = tile.getAttribute('data-category') || 'Other';
                var searchText = tile.getAttribute('data-search') || '';
                var matchesCat = (cat === 'All' || tileCat === cat);
                var matchesQuery = (q === '' || searchText.indexOf(q) !== -1);
                var visible = matchesCat && matchesQuery;
                tile.hidden = !visible;
                if (visible) visibleCount++;
            });

            if (emptyEl) {
                emptyEl.hidden = visibleCount > 0;
            }
        };

        tiles.forEach(function (tile) {
            var cb = tile.querySelector('input[type="checkbox"]');
            if (cb) {
                cb.addEventListener('change', updateSelectionState);
            }
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }
        if (categorySelect) {
            categorySelect.addEventListener('change', applyFilters);
        }

        if (reviewBtn && reviewBox && reviewList) {
            reviewBtn.addEventListener('click', function (event) {
                var selected = tiles
                    .map(function (t) { return t.querySelector('input[type="checkbox"]'); })
                    .filter(function (cb) { return cb && cb.checked; });

                if (selected.length === 0) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();
                reviewList.innerHTML = '';
                selected.forEach(function (cb) {
                    var li = document.createElement('li');
                    var b = document.createElement('strong');
                    b.textContent = cb.getAttribute('data-service-name') || '';
                    li.appendChild(b);

                    var desc = cb.getAttribute('data-service-desc') || '';
                    if (desc) {
                        var sm = document.createElement('small');
                        sm.textContent = ' — ' + desc;
                        li.appendChild(sm);
                    }
                    reviewList.appendChild(li);
                });

                reviewBox.hidden = false;
                reviewBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        }

        var submitBtn = document.getElementById('submitSevaRequest');
        var sevaForm = document.getElementById('sevaRequestForm');
        if (submitBtn && sevaForm) {
            sevaForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving Request...';
            });
        }

        updateSelectionState();
        applyFilters();
    }

    // 5. CSP-Safe Top-Level Redirect after Jotform Thank You Callback (/upcoming-seva/complete)
    var topRedirectTarget = document.body ? document.body.getAttribute('data-top-redirect') : null;
    if (topRedirectTarget) {
        try {
            window.top.location.href = topRedirectTarget;
        } catch (err) {
            window.location.href = topRedirectTarget;
        }
        return;
    }

    // 6. Embedded Jotform Auto-Resize (Form 211427596488165)
    var jotformFrame = document.querySelector('iframe[data-jotform-embed="1"]');
    if (jotformFrame) {
        window.addEventListener('message', function (e) {
            if (typeof e.data !== 'string' || e.origin.indexOf('jotform.com') === -1) return;
            var args = e.data.split(':');
            if (args[0] === 'setHeight' && args[1]) {
                jotformFrame.style.height = (parseInt(args[1], 10) + 40) + 'px';
            } else if (args[0] === 'scrollIntoView') {
                jotformFrame.scrollIntoView({ behavior: 'smooth' });
            }
        });
    }

// 7. My Sevas Details Modal
    var sevaModal = document.getElementById('sevaDetailsModal');
    var sevaModalBody = document.getElementById('sevaModalBody');
    var sevaModalTitle = document.getElementById('modalEventTitle');
    var closeSevaModal = document.getElementById('closeSevaModal');
    if (sevaModal && sevaModalBody) {
        var escHtml = function (str) {
            var d = document.createElement('div');
            d.textContent = str == null ? '' : String(str);
            return d.innerHTML;
        };

        document.querySelectorAll('.js-view-seva-details').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var data = JSON.parse(btn.getAttribute('data-booking') || '{}');
                if (sevaModalTitle) {
                    sevaModalTitle.textContent = data.event_name || 'Seva Booking Details';
                }

                var itemsHtml = (data.items && data.items.length)
                    ? '<ul>' + data.items.map(function (it) {
                        var amtNum = Number(it.amount || 0);
                        var amtStr = amtNum > 0 ? ' — $' + amtNum.toFixed(2) : '';
                        return '<li><strong>' + escHtml(it.name) + '</strong> (Qty: ' + escHtml(it.quantity || 1) + ')' + amtStr + '</li>';
                    }).join('') + '</ul>'
                    : '<p>See summary in table.</p>';

                sevaModalBody.innerHTML =
                    '<div class="detail-meta">' +
                        '<p><strong>Category:</strong> ' + escHtml(data.category || 'Seva') + '</p>' +
                        '<p><strong>Date:</strong> ' + escHtml(data.date) + '</p>' +
                        '<p><strong>Transaction / Ref ID:</strong> <code>' + escHtml(data.transaction_id) + '</code></p>' +
                        '<p><strong>Submission ID:</strong> <code>' + escHtml(data.submission_id) + '</code></p>' +
                        '<p><strong>Total Amount:</strong> ' + escHtml(data.total_amount) + '</p>' +
                        '<p><strong>Status:</strong> ' + escHtml(data.status) + ' &middot; <strong>Confirmation Email:</strong> ' + escHtml(data.email_sent) + '</p>' +
                    '</div>' +
                    '<h3>Selected Sevas</h3>' + itemsHtml +
                    '<h3>Seva Sponsor Details</h3>' +
                    '<pre class="family-snapshot-box">' + escHtml(data.family) + '</pre>';

                sevaModal.showModal();
            });
        });

        if (closeSevaModal) {
            closeSevaModal.addEventListener('click', function () { sevaModal.close(); });
        }
        sevaModal.addEventListener('click', function (e) {
            if (e.target === sevaModal) sevaModal.close();
        });
    }

    // 8. Left Sidebar Book Seva Submenu Toggle
    document.querySelectorAll('[data-submenu-toggle]').forEach(function (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            var group = toggleBtn.closest('.menu-group');
            if (!group) return;
            var isOpen = group.classList.toggle('is-open');
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    });

    // 9. My Sevas Category Filter Tabs
    var filterButtons = document.querySelectorAll('[data-seva-filter]');
    var mySevasRows = document.querySelectorAll('#mySevasTable tbody tr');
    var filterEmptyMsg = document.getElementById('mySevasFilterEmpty');
    if (filterButtons.length && mySevasRows.length) {
        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetType = btn.getAttribute('data-seva-filter') || 'all';

                filterButtons.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');

                var visibleCount = 0;
                mySevasRows.forEach(function (row) {
                    var rowType = row.getAttribute('data-seva-type') || '';
                    var show = (targetType === 'all' || rowType === targetType);
                    row.style.display = show ? '' : 'none';
                    if (show) visibleCount++;
                });

                if (filterEmptyMsg) {
                    filterEmptyMsg.style.display = visibleCount === 0 ? 'block' : 'none';
                }
            });
        });
    }
    // 10. Book Seva 2-Option Chooser Modal (Dashboard Quick Card & Mobile Bottom Nav)
    var sevaChooserModal = document.getElementById('bookSevaChooserModal');
    var closeSevaChooser = document.getElementById('closeBookSevaChooser');
    if (sevaChooserModal) {
        document.querySelectorAll('[data-open-seva-chooser]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                if (typeof sevaChooserModal.showModal === 'function') {
                    sevaChooserModal.showModal();
                } else {
                    sevaChooserModal.setAttribute('open', 'open');
                }
            });
        });

        if (closeSevaChooser) {
            closeSevaChooser.addEventListener('click', function () {
                sevaChooserModal.close();
            });
        }

        sevaChooserModal.addEventListener('click', function (e) {
            if (e.target === sevaChooserModal) {
                sevaChooserModal.close();
            }
        });
    }
})();

/* === Dashboard Cropped Upcoming Events Iframe Scaling === */
(function () {
    var widget = document.querySelector('.events-crop-widget');
    var viewport = document.getElementById('eventsViewport');
    var scaler = document.getElementById('eventsScaler');
    var stage = document.getElementById('eventsStage');

    if (!widget || !viewport || !scaler || !stage) {
        return;
    }

    var mobileQuery = window.matchMedia('(max-width: 768px)');

    function updateEventsScale() {
        if (mobileQuery.matches) {
            // Let mobile CSS render the iframe at true 100% width
            stage.style.transform = '';
            scaler.style.width = '';
            scaler.style.height = '';
            return;
        }

        var styles = getComputedStyle(widget);
        var cropWidth = parseFloat(styles.getPropertyValue('--events-crop-width')) || 720;
        var contentHeight = parseFloat(styles.getPropertyValue('--events-content-height')) || 980;
        var availableWidth = viewport.clientWidth;

        if (availableWidth <= 0) {
            return;
        }

        var scale = Math.min(1, availableWidth / cropWidth);
        stage.style.transform = 'scale(' + scale + ')';
        scaler.style.width = (cropWidth * scale) + 'px';
        scaler.style.height = (contentHeight * scale) + 'px';
    }

    window.addEventListener('resize', updateEventsScale);
    if (mobileQuery.addEventListener) {
        mobileQuery.addEventListener('change', updateEventsScale);
    }
    if ('ResizeObserver' in window) {
        new ResizeObserver(updateEventsScale).observe(viewport);
    }
    updateEventsScale();
})();

/* ---------- Admin Pooja Services: Status & Date Filter Tabs + Confirm & Change Date Modals ---------- */
(function () {
    const statusButtons = document.querySelectorAll('[data-admin-status-filter]');
    const dateButtons = document.querySelectorAll('[data-admin-date-filter]');
    const table = document.getElementById('adminPoojaTable');
    const emptyMsg = document.getElementById('adminPoojaFilterEmpty');

    if ((statusButtons.length || dateButtons.length) && table) {
        const rows = table.querySelectorAll('tbody tr');
        let activeStatus = 'all';
        let activeDate = 'all';

        function applyAdminFilters() {
            let visible = 0;

            rows.forEach(function (row) {
                const rowStatus = row.getAttribute('data-approval-status') || 'pending';
                const statusMatch = (activeStatus === 'all' || rowStatus === activeStatus);

                let dateMatch = true;
                if (activeDate === 'today') {
                    dateMatch = row.getAttribute('data-is-today') === '1';
                } else if (activeDate === 'week') {
                    dateMatch = row.getAttribute('data-is-week') === '1';
                } else if (activeDate === 'month') {
                    dateMatch = row.getAttribute('data-is-month') === '1';
                }

                const show = statusMatch && dateMatch;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            if (emptyMsg) {
                emptyMsg.style.display = visible === 0 ? 'block' : 'none';
            }
        }

        statusButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeStatus = btn.getAttribute('data-admin-status-filter') || 'all';
                statusButtons.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                applyAdminFilters();
            });
        });

        dateButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                activeDate = btn.getAttribute('data-admin-date-filter') || 'all';
                dateButtons.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                applyAdminFilters();
            });
        });
    }

    // Confirm Seva Modal
    const confirmModal = document.getElementById('confirmSevaModal');
    const closeBtn = document.getElementById('closeConfirmSevaModal');
    const cancelBtn = document.getElementById('cancelConfirmSevaBtn');
    const bookingIdInput = document.getElementById('confirmBookingId');
    const summaryText = document.getElementById('confirmSevaSummaryText');
    const notesInput = document.getElementById('admin_notes');

    if (confirmModal && bookingIdInput) {
        document.querySelectorAll('.js-open-confirm-seva').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id = btn.getAttribute('data-booking-id') || '';
                const devotee = btn.getAttribute('data-devotee-name') || 'Devotee';
                const seva = btn.getAttribute('data-seva-summary') || 'Pooja Service';

                bookingIdInput.value = id;
                if (notesInput) notesInput.value = '';
                if (summaryText) {
                    summaryText.textContent = 'Confirm "' + seva + '" for ' + devotee + ' (Booking #' + id + ')?';
                }

                if (typeof confirmModal.showModal === 'function') {
                    confirmModal.showModal();
                } else {
                    confirmModal.setAttribute('open', 'open');
                }
            });
        });

        function closeConfirmModal() {
            if (typeof confirmModal.close === 'function') {
                confirmModal.close();
            } else {
                confirmModal.removeAttribute('open');
            }
        }

        if (closeBtn) closeBtn.addEventListener('click', closeConfirmModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeConfirmModal);
        confirmModal.addEventListener('click', function (e) {
            if (e.target === confirmModal) closeConfirmModal();
        });
    }

    // Change Pooja Date & Time Modal
    const editDateModal = document.getElementById('editSevaDateModal');
    const closeEditDateBtn = document.getElementById('closeEditSevaDateModal');
    const cancelEditDateBtn = document.getElementById('cancelEditSevaDateBtn');
    const editDateBookingId = document.getElementById('editDateBookingId');
    const editDateInput = document.getElementById('editSevaDateInput');
    const editTimeInput = document.getElementById('editSevaTimeInput');
    const editDateSummaryText = document.getElementById('editSevaDateSummaryText');

    if (editDateModal && editDateBookingId) {
        document.querySelectorAll('.js-open-edit-seva-date').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id = btn.getAttribute('data-booking-id') || '';
                const devotee = btn.getAttribute('data-devotee-name') || 'Devotee';
                const seva = btn.getAttribute('data-seva-summary') || 'Pooja Service';
                const currentDate = btn.getAttribute('data-current-date') || '';
                const currentTime = btn.getAttribute('data-current-time') || '';

                editDateBookingId.value = id;
                if (editDateInput) editDateInput.value = currentDate;
                if (editTimeInput) editTimeInput.value = currentTime;
                if (editDateSummaryText) {
                    editDateSummaryText.textContent = 'Update Pooja Date & Time for "' + seva + '" — ' + devotee + ' (Booking #' + id + ').';
                }

                if (typeof editDateModal.showModal === 'function') {
                    editDateModal.showModal();
                } else {
                    editDateModal.setAttribute('open', 'open');
                }
            });
        });

        function closeEditDateModal() {
            if (typeof editDateModal.close === 'function') {
                editDateModal.close();
            } else {
                editDateModal.removeAttribute('open');
            }
        }

        if (closeEditDateBtn) closeEditDateBtn.addEventListener('click', closeEditDateModal);
        if (cancelEditDateBtn) cancelEditDateBtn.addEventListener('click', closeEditDateModal);
        editDateModal.addEventListener('click', function (e) {
            if (e.target === editDateModal) closeEditDateModal();
        });
    }
    // Cancel Seva Modal
    const cancelModal = document.getElementById('cancelSevaModal');
    const closeCancelBtn = document.getElementById('closeCancelSevaModal');
    const backCancelBtn = document.getElementById('cancelCancelSevaBtn');
    const cancelBookingIdInput = document.getElementById('cancelBookingId');
    const cancelSummaryText = document.getElementById('cancelSevaSummaryText');
    const cancelNotesInput = document.getElementById('cancel_admin_notes');

    if (cancelModal && cancelBookingIdInput) {
        document.querySelectorAll('.js-open-cancel-seva').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const id = btn.getAttribute('data-booking-id') || '';
                const devotee = btn.getAttribute('data-devotee-name') || 'Devotee';
                const seva = btn.getAttribute('data-seva-summary') || 'Pooja Service';

                cancelBookingIdInput.value = id;
                if (cancelNotesInput) cancelNotesInput.value = '';
                if (cancelSummaryText) {
                    cancelSummaryText.textContent = 'Cancel "' + seva + '" for ' + devotee + ' (Booking #' + id + ')? Both the devotee and admin will receive a cancellation email.';
                }

                if (typeof cancelModal.showModal === 'function') {
                    cancelModal.showModal();
                } else {
                    cancelModal.setAttribute('open', 'open');
                }
            });
        });

        function closeCancelModal() {
            if (typeof cancelModal.close === 'function') {
                cancelModal.close();
            } else {
                cancelModal.removeAttribute('open');
            }
        }

        if (closeCancelBtn) closeCancelBtn.addEventListener('click', closeCancelModal);
        if (backCancelBtn) backCancelBtn.addEventListener('click', closeCancelModal);
        cancelModal.addEventListener('click', function (e) {
            if (e.target === cancelModal) closeCancelModal();
        });
    }
})();