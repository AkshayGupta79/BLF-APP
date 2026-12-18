/**
 * BLF Member Web Portal - Main Application Logic
 * Integrates directly with api/index.php for all data operations.
 */

(function (window) {
    const App = {
        currentUser: null,
        currentGroup: null,
        allMembers: [],
        currentPeriod: 3,
        currentSpecificMonth: '',
        currentMeetingNotification: null,

        init: async function () {
            // Require authentication
            if (!window.Auth.requireAuth()) return;

            this.currentUser = window.Auth.getUser();
            this.currentGroup = window.Auth.getGroup();

            this.setupNavigation();
            this.renderHeaderAndUser();
            this.setupEventHandlers();

            // Load initial core data
            await this.loadAllMembers();
            await this.loadDashboard();
            await this.loadNextMeeting();
            await this.loadMembershipData();
        },

        // ─── NAVIGATION ────────────────────────────────────────────────────────
        setupNavigation: function () {
            const navLinks = document.querySelectorAll('.nav-link-custom[data-view]');
            navLinks.forEach(link => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    const viewName = link.getAttribute('data-view');
                    this.switchView(viewName);
                });
            });

            // Normalize initial URL hash without adding an extra history entry
            const initialHash = window.location.hash.replace('#', '');
            if (initialHash) {
                this.switchView(initialHash, false);
            } else if (window.history && window.history.replaceState) {
                window.history.replaceState(null, '', '#dashboard');
            }

            // Support browser Back / Forward buttons
            window.addEventListener('hashchange', () => {
                // Close any open modal so backdrop doesn't get stuck on Back navigation
                document.querySelectorAll('.modal.show').forEach(modalEl => {
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                });

                const targetHash = window.location.hash.replace('#', '') || 'dashboard';
                this.switchView(targetHash, false);
            });
        },

        switchView: function (viewName, updateHash = true) {
            const views = document.querySelectorAll('.portal-view');
            const navLinks = document.querySelectorAll('.nav-link-custom[data-view]');

            let targetView = document.getElementById('view-' + viewName);
            if (!targetView) {
                viewName = 'dashboard';
                targetView = document.getElementById('view-dashboard');
            }

            views.forEach(v => v.classList.add('d-none'));
            targetView.classList.remove('d-none');

            navLinks.forEach(link => {
                if (link.getAttribute('data-view') === viewName) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });

            // Close mobile sidebar drawer on view switch
            document.getElementById('portalSidebar')?.classList.remove('show');

            if (updateHash && window.location.hash !== '#' + viewName) {
                window.location.hash = viewName;
            }

            // Trigger view-specific loads
            if (viewName === 'slips-history') {
                this.loadSlipsHistory();
            } else if (viewName === 'visitors') {
                this.loadVisitors();
            } else if (viewName === 'directory') {
                this.renderDirectory(this.allMembers);
            } else if (viewName === 'events') {
                this.loadEvents();
            } else if (viewName === 'groups') {
                this.loadGroups();
            } else if (viewName === 'gallery') {
                this.loadGallery();
            } else if (viewName === 'membership') {
                this.loadMembershipData();
            } else if (viewName === 'profile') {
                this.populateProfileForm();
            }
        },

        switchSlipsTab: function (tabId, subTab = '') {
            this.switchView('slips-history');

            const tabBtnMap = {
                'referrals-given': 'tab-ref-given-btn',
                'ref-given': 'tab-ref-given-btn',
                'referrals-received': 'tab-ref-received-btn',
                'ref-received': 'tab-ref-received-btn',
                'meetings': 'tab-meetings-btn',
                'tyfcb': 'tab-tyfcb-btn',
                'appreciations': 'tab-appreciations-btn'
            };

            const btnId = tabBtnMap[tabId] || ('tab-' + tabId);
            const triggerEl = document.getElementById(btnId);
            if (triggerEl) {
                bootstrap.Tab.getOrCreateInstance(triggerEl).show();
            }

            if (tabId === 'tyfcb' && subTab) {
                this.toggleTyfcbSubTab(subTab);
            } else if (tabId === 'meetings' && subTab) {
                this.toggleMeetingSubTab(subTab);
            } else if (tabId === 'appreciations' && subTab) {
                this.toggleAppreciationSubTab(subTab);
            }
        },

        // ─── EVENTS & NOTICES (Matching Flutter NotificationScreen) ─────────────
        rawPersonalNotifications: [],
        currentPersonalEventsSubTab: 'received',

        loadEvents: async function () {
            const grid = document.getElementById('events-grid');
            const u = this.currentUser;
            if (!grid) return;

            const [adminRes, personalRes] = await Promise.all([
                window.ApiClient.request('fetchWithFilters', {
                    table: 'admin_event_create',
                    order_by: { field: 'sno', direction: 'DESC' }
                }),
                u ? window.ApiClient.request('fetchWithFilters', {
                    table: 'notification',
                    where: { user_id: u.sno },
                    order_by: { field: 'sno', direction: 'DESC' }
                }) : Promise.resolve({ status: false, data: [] })
            ]);

            if (adminRes && adminRes.status && Array.isArray(adminRes.data) && adminRes.data.length > 0) {
                grid.innerHTML = adminRes.data.map(ev => {
                    const imgUrl = ev.image ? window.AppConfig.getFullImageUrl(ev.image) : '';
                    return `
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border rounded-3 shadow-sm overflow-hidden">
                                ${imgUrl ? `<img src="${imgUrl}" class="card-img-top" style="height: 180px; object-fit: cover;" alt="Event Banner">` : ''}
                                <div class="card-body p-4 d-flex flex-column">
                                    <span class="badge bg-primary-subtle text-primary border mb-2 align-self-start"><i class="ri-calendar-event-line"></i> BLF Official Event</span>
                                    <h5 class="fw-bold mb-2">${ev.event_name || 'Conclave & Summit'}</h5>
                                    <div class="text-muted small mb-2">
                                        <div><i class="ri-calendar-line text-primary me-1"></i> ${window.AppConfig.formatDate(ev.event_date)} &bull; ${ev.event_time || '07:30 AM'}</div>
                                        <div><i class="ri-map-pin-line text-primary me-1"></i> ${ev.event_location || 'Designated Venue'}</div>
                                    </div>
                                    <p class="card-text text-slate small mb-0 mt-auto">${ev.event_description || ev.description || 'Join fellow BLF leaders for this major networking opportunity.'}</p>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                grid.innerHTML = `
                    <div class="col-12 text-center text-muted py-5">
                        <i class="ri-shield-user-line fs-1 d-block mb-2 opacity-50"></i>
                        <div class="fw-bold">No Admin Events found</div>
                        <small>Events created by Admin will appear here</small>
                    </div>
                `;
            }

            this.rawPersonalNotifications = (personalRes && personalRes.status && Array.isArray(personalRes.data))
                ? personalRes.data.filter(n => (n.notification_type || '').toLowerCase() !== 'attendance')
                : [];

            const elTotal = document.getElementById('count-personal-events');
            if (elTotal) elTotal.textContent = this.rawPersonalNotifications.length;
            const elRec = document.getElementById('count-personal-received');
            if (elRec) elRec.textContent = this.rawPersonalNotifications.length;
            const elCreated = document.getElementById('count-personal-created');
            if (elCreated) elCreated.textContent = 0;

            this.renderPersonalEvents();
        },

        togglePersonalEventsSubTab: function (subTab) {
            this.currentPersonalEventsSubTab = subTab;
            const btnRec = document.getElementById('subtab-personal-received');
            const btnCreated = document.getElementById('subtab-personal-created');
            if (subTab === 'received') {
                btnRec?.classList.add('active');
                btnCreated?.classList.remove('active');
            } else {
                btnCreated?.classList.add('active');
                btnRec?.classList.remove('active');
            }
            this.renderPersonalEvents();
        },

        renderPersonalEvents: function () {
            const listEl = document.getElementById('personal-events-list');
            if (!listEl) return;

            if (this.currentPersonalEventsSubTab === 'created') {
                listEl.innerHTML = '<div class="text-center text-muted py-5">No personal created events found.</div>';
                return;
            }

            const data = this.rawPersonalNotifications || [];
            if (!data.length) {
                listEl.innerHTML = '<div class="text-center text-muted py-5">No personal notifications or received punch alerts yet.</div>';
                return;
            }

            listEl.innerHTML = data.map(n => {
                const title = this.escapeHtml(n.title || n.notification_title || n.notification_type || 'BLF Notification');
                const body = this.escapeHtml(n.message || n.notification_detail || n.description || 'You received a new update.');
                const isUnread = n.is_read == 0 || n.status == 0;
                return `
                    <div class="bg-white border rounded-4 p-3 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-success-subtle text-success border"><i class="ri-user-line me-1"></i>Personal Event</span>
                                ${isUnread ? '<span class="badge bg-danger-subtle text-danger border"><i class="ri-mail-unread-line me-1"></i>UNREAD</span>' : ''}
                            </div>
                            <small class="text-muted">${window.AppConfig.formatDate(n.date || n.notification_push_date)}</small>
                        </div>
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; background: #edf8f4; color: #0f6f50;">
                                <i class="ri-calendar-event-line fs-5"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark">${title}</div>
                                <div class="small text-muted">${body}</div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        },

        // ─── CHAPTERS & GROUPS (Matching Flutter Groups_View) ────────────────────
        rawGroups: [],
        myGroupsOnly: false,

        loadGroups: async function () {
            const grid = document.getElementById('groups-grid');
            if (!grid) return;

            const res = await window.ApiClient.request('fetch', {}, {
                table: 'group'
            });

            this.rawGroups = (res && res.status && Array.isArray(res.data)) ? res.data : [];
            this.renderGroups();
        },

        toggleMyGroupsOnly: function () {
            this.myGroupsOnly = !this.myGroupsOnly;
            const btn = document.getElementById('btn-toggle-my-groups');
            if (btn) {
                btn.classList.toggle('active', this.myGroupsOnly);
            }
            this.renderGroups();
        },

        renderGroups: function () {
            const grid = document.getElementById('groups-grid');
            if (!grid) return;

            const query = (document.getElementById('groups-search-input')?.value || '').toLowerCase().trim();
            const userGroupId = this.currentUser ? String(this.currentUser.group_id || '') : '';

            const filtered = this.rawGroups.filter(g => {
                if (this.myGroupsOnly && userGroupId && String(g.sno) !== userGroupId) {
                    return false;
                }
                if (!query) return true;
                const haystack = `${g.name || ''} ${g.city || ''} ${g.address || ''} ${g.description || ''}`.toLowerCase();
                return haystack.includes(query);
            });

            if (filtered.length > 0) {
                grid.innerHTML = filtered.map(g => {
                    const logoUrl = g.image ? window.AppConfig.getFullImageUrl(g.image) : 'assets/img/default-avatar.svg';
                    const isMine = userGroupId && String(g.sno) === userGroupId;
                    return `
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border rounded-3 shadow-sm p-4 d-flex flex-column">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <img src="${logoUrl}" alt="Chapter Logo" class="rounded-circle border" style="width: 50px; height: 50px; object-fit: cover;">
                                    <div>
                                        <h5 class="fw-bold mb-0">${this.escapeHtml(g.name || 'BLF Chapter')}</h5>
                                        <small class="text-muted"><i class="ri-map-pin-2-line"></i> ${this.escapeHtml(g.city || 'Regional Chapter')}</small>
                                    </div>
                                </div>
                                <div class="small text-muted mb-3">
                                    <div><strong>Meeting Day:</strong> ${this.escapeHtml(g.meeting_day || 'Weekly Morning')}</div>
                                    <div><strong>Time:</strong> ${this.escapeHtml(g.meeting_time || '07:30 AM')}</div>
                                    <div><strong>Venue:</strong> ${this.escapeHtml(g.address || 'Chapter Venue')}</div>
                                </div>
                                <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                    <span class="badge ${isMine ? 'bg-primary-subtle text-primary' : 'bg-success-subtle text-success'} border">${isMine ? 'My Chapter' : 'Active Chapter'}</span>
                                    <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="App.filterDirectoryByChapter('${g.sno}', '${(g.name || '').replace(/'/g, "\\'")}')">View Members</button>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                grid.innerHTML = '<div class="col-12 text-center text-muted py-5">No chapter groups found matching your filter.</div>';
            }
        },

        filterDirectoryByChapter: function (groupId, chapterName) {
            this.switchView('directory');
            const searchInput = document.getElementById('directory-search-input');
            if (searchInput) {
                searchInput.value = '';
                searchInput.placeholder = chapterName ? `Filtered by ${chapterName} (type to search all)` : 'Search by name, company, category...';
            }
            const filtered = this.allMembers.filter(m =>
                String(m.group_id) === String(groupId) ||
                (chapterName && (m.group_name || '').toLowerCase() === chapterName.toLowerCase())
            );
            this.renderDirectory(filtered);
        },

        // ─── MEDIA GALLERY (Matching Flutter GalleryView) ────────────────────────
        loadGallery: async function () {
            const grid = document.getElementById('gallery-grid');
            const myGrid = document.getElementById('my-gallery-grid');
            const u = this.currentUser;
            if (!grid) return;

            const res = await window.ApiClient.request('fetchWithFilters', {
                table: 'gallery',
                order_by: { field: 'sno', direction: 'DESC' }
            });

            const items = (res && res.status && Array.isArray(res.data)) ? res.data : [];
            const renderCard = (item) => {
                const imgUrl = item.file ? window.AppConfig.getFullImageUrl(item.file) : '';
                if (!imgUrl) return '';
                return `
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="card border rounded-3 overflow-hidden shadow-sm h-100">
                            <a href="${imgUrl}" target="_blank">
                                <img src="${imgUrl}" alt="Gallery Photo" class="w-100" style="height: 180px; object-fit: cover;" loading="lazy">
                            </a>
                            <div class="p-2 small text-muted text-center" style="font-size: 11px;">
                                ${window.AppConfig.formatDate(item.date)}
                            </div>
                        </div>
                    </div>
                `;
            };

            if (items.length > 0) {
                grid.innerHTML = items.map(renderCard).join('');
            } else {
                grid.innerHTML = '<div class="col-12 text-center text-muted py-5">No photos in the gallery yet.</div>';
            }

            if (myGrid && u) {
                const myItems = items.filter(item => String(item.user_id) === String(u.sno));
                const countEl = document.getElementById('count-my-uploads');
                if (countEl) countEl.textContent = myItems.length;
                if (myItems.length > 0) {
                    myGrid.innerHTML = myItems.map(renderCard).join('');
                } else {
                    myGrid.innerHTML = `
                        <div class="col-12 text-center text-muted py-4">
                            <i class="ri-image-line fs-1 d-block mb-2 opacity-50"></i>
                            No Media Uploaded Yet
                        </div>
                    `;
                }
            }
        },

        // ─── HEADER & PROFILE DATA ──────────────────────────────────────────────
        renderHeaderAndUser: function () {
            const u = this.currentUser;
            const g = this.currentGroup;

            if (!u) return;

            // Name, avatar, company
            document.querySelectorAll('.user-display-name').forEach(el => el.textContent = u.name || 'Member');
            document.querySelectorAll('.user-display-company').forEach(el => el.textContent = u.company_name || u.company || 'BLF Member');
            document.querySelectorAll('.user-display-email').forEach(el => el.textContent = u.email || '');

            const catEl = document.getElementById('banner-user-category');
            if (catEl) {
                catEl.textContent = u.category || u.business_category || 'Business Member';
            }

            const avatarUrl = window.AppConfig.getFullImageUrl(u.profile_image);
            document.querySelectorAll('.user-display-avatar').forEach(img => {
                img.src = avatarUrl;
                img.onerror = () => { img.src = 'assets/img/default-avatar.svg'; };
            });

            // Chapter Badge & Name
            const chapterName = g && g.name ? g.name : (u.group_name || 'BLF Chapter');
            const chapterEl = document.getElementById('topbar-chapter-name');
            if (chapterEl) {
                chapterEl.textContent = chapterName;
            }
            document.querySelectorAll('.user-display-chapter').forEach(el => el.textContent = chapterName);

            // Validity Pill
            this.updateValidityPill(u.subscription_expired, u.grace_until);
        },

        updateValidityPill: function (expiryDate, graceUntil) {
            const pill = document.getElementById('topbar-validity-pill');
            if (!pill) return;

            const today = new Date().toISOString().split('T')[0];

            if (!expiryDate || expiryDate === '0000-00-00') {
                pill.className = 'validity-pill warning';
                pill.innerHTML = '<i class="ri-time-line"></i> Membership: Not Set';
                return;
            }

            const exp = new Date(expiryDate);
            const now = new Date(today);
            const diffDays = Math.ceil((exp - now) / (1000 * 60 * 60 * 24));

            if (diffDays > 30) {
                pill.className = 'validity-pill active';
                pill.innerHTML = `<i class="ri-checkbox-circle-line"></i> Active: ${diffDays} Days Left`;
            } else if (diffDays >= 0) {
                pill.className = 'validity-pill warning';
                pill.innerHTML = `<i class="ri-alarm-warning-line"></i> Expiring Soon: ${diffDays} Days Left`;
            } else {
                // Check if grace active
                if (graceUntil && graceUntil >= today) {
                    pill.className = 'validity-pill warning';
                    pill.innerHTML = `<i class="ri-shield-star-line"></i> Grace Period Active (till ${window.AppConfig.formatDate(graceUntil)})`;
                } else {
                    pill.className = 'validity-pill expired';
                    pill.innerHTML = `<i class="ri-error-warning-line"></i> Expired (${Math.abs(diffDays)}d ago)`;
                }
            }
        },

        // ─── DASHBOARD DATA ─────────────────────────────────────────────────────
        loadDashboard: async function () {
            const u = this.currentUser;
            if (!u) return;

            // All-Time Dashboard
            const res = await window.ApiClient.request('user_dashboard', { sno: u.sno });
            if (res && res.status) {
                const refGiven = res.referral?.given ?? res.referral_given ?? 0;
                const refReceived = res.referral?.received ?? res.referral_received ?? 0;
                const tyfcbAmount = res.thankyou?.total_amount ?? res.thankyou_amount ?? 0;
                const tyfcbCount = res.thankyou?.given_Thankyou_count ?? res.thankyou_count ?? 0;
                const meetingCount = res.meeting?.total ?? res.meeting_count ?? 0;

                // Update Top Banner Stats
                const topMeetings = document.getElementById('top-stat-meetings');
                if (topMeetings) topMeetings.textContent = meetingCount;

                const topRef = document.getElementById('top-stat-referrals');
                if (topRef) topRef.textContent = refGiven;

                const topRev = document.getElementById('top-stat-revenue');
                if (topRev) topRev.textContent = window.AppConfig.formatCurrency(tyfcbAmount);
            }

            // Periodic Business Performance (6 Punch KPI Cards)
            await this.loadPerformance(this.currentPeriod, this.currentSpecificMonth);
        },

        loadPerformance: async function (months, specificMonth = '') {
            this.currentPeriod = months;
            this.currentSpecificMonth = specificMonth;
            const u = this.currentUser;
            if (!u) return;

            // Highlight period buttons
            document.querySelectorAll('.period-btn').forEach(btn => {
                if (parseInt(btn.getAttribute('data-period')) === months && !specificMonth) {
                    btn.classList.add('active');
                } else if (!specificMonth) {
                    btn.classList.remove('active');
                } else {
                    btn.classList.remove('active');
                }
            });

            // Handle Month Filter Dropdown & Clear button UI
            const monthSelect = document.getElementById('perf-month-select');
            const clearBtn = document.getElementById('btn-clear-month-filter');
            if (monthSelect) {
                monthSelect.value = specificMonth;
            }
            if (clearBtn) {
                if (specificMonth) {
                    clearBtn.classList.remove('d-none');
                } else {
                    clearBtn.classList.add('d-none');
                }
            }

            const payload = {
                sno: u.sno,
                period_months: months
            };
            if (specificMonth) {
                const currentYear = new Date().getFullYear();
                payload.month = `${currentYear}-${specificMonth}`;
            }

            const [res, refRecRes, appGivenRes, appRecRes] = await Promise.all([
                window.ApiClient.request('user_dashboard_monthly', payload),
                window.ApiClient.request('fetchWithFilters', {
                    table: 'referral',
                    where: { referral_user_id: u.sno },
                    order_by: { field: 'sno', direction: 'DESC' }
                }),
                window.ApiClient.request('fetchWithFilters', {
                    table: 'feedback_testimonial',
                    where: { user_id: u.sno },
                    order_by: { field: 'sno', direction: 'DESC' }
                }),
                window.ApiClient.request('fetchWithFilters', {
                    table: 'feedback_testimonial',
                    where: { member_id: u.sno },
                    order_by: { field: 'sno', direction: 'DESC' }
                })
            ]);

            if (res && res.status) {
                const startDate = res.period?.start_date || '';
                const endDate = res.period?.end_date || '';
                const filterByPeriod = (rows) => {
                    if (!Array.isArray(rows)) return 0;
                    if (startDate && endDate) {
                        return rows.filter(r => r.date && r.date >= startDate && r.date <= endDate).length;
                    }
                    return rows.length;
                };

                // BAC Given
                const bacGivenAmount = parseFloat(res.thankyou?.given_Thankyou_total_amount) || 0;
                const bacGivenCount = res.thankyou?.given_Thankyou_count ?? 0;

                // BAC Received
                const bacReceivedAmount = parseFloat(res.thankyou?.received_Thankyou_total_amount) || 0;
                const bacReceivedCount = res.thankyou?.received_Thankyou_count ?? 0;

                // Referrals
                const refInside = res.referral?.inside_count ?? 0;
                const refOutside = res.referral?.outside_count ?? 0;
                const refGivenTotal = refInside + refOutside;
                const refReceived = (refRecRes && refRecRes.status) ? filterByPeriod(refRecRes.data) : 0;

                // Meetings & Product Appreciation
                const p2pCount = res.person_to_person_count ?? 0;
                const appGivenCount = (appGivenRes && appGivenRes.status) ? filterByPeriod(appGivenRes.data) : 0;
                const appRecCount = (appRecRes && appRecRes.status) ? filterByPeriod(appRecRes.data) : 0;

                // Update 6 Punch-Themed KPI Cards
                const elBacGivenCount = document.getElementById('kpi-bac-given-count');
                if (elBacGivenCount) elBacGivenCount.textContent = bacGivenCount;

                const elBacGivenAmount = document.getElementById('kpi-bac-given-amount');
                if (elBacGivenAmount) {
                    elBacGivenAmount.textContent = window.AppConfig.formatCurrency(bacGivenAmount);
                    elBacGivenAmount.classList.toggle('d-none', bacGivenAmount <= 0);
                }

                const elBacRecCount = document.getElementById('kpi-bac-received-count');
                if (elBacRecCount) elBacRecCount.textContent = bacReceivedCount;

                const elBacRecAmount = document.getElementById('kpi-bac-received-amount');
                if (elBacRecAmount) {
                    elBacRecAmount.textContent = window.AppConfig.formatCurrency(bacReceivedAmount);
                    elBacRecAmount.classList.toggle('d-none', bacReceivedAmount <= 0);
                }

                const elRefGivenTotal = document.getElementById('kpi-ref-given-total');
                if (elRefGivenTotal) elRefGivenTotal.textContent = refGivenTotal;

                const elRefGivenSub = document.getElementById('kpi-ref-given-sub');
                if (elRefGivenSub) elRefGivenSub.textContent = `Inside: ${refInside} | Outside: ${refOutside}`;

                const elRefRecCount = document.getElementById('kpi-ref-received-count');
                if (elRefRecCount) elRefRecCount.textContent = refReceived;

                const elP2pCount = document.getElementById('kpi-p2p-count');
                if (elP2pCount) elP2pCount.textContent = p2pCount;

                const elAppGiven = document.getElementById('kpi-appreciation-given');
                if (elAppGiven) elAppGiven.textContent = appGivenCount;

                const elAppRec = document.getElementById('kpi-appreciation-received');
                if (elAppRec) elAppRec.textContent = appRecCount;
            }
        },

        // ─── NEXT MEETING & ATTENDANCE ──────────────────────────────────────────
        loadNextMeeting: async function () {
            const u = this.currentUser;
            if (!u) return;

            // Fetch upcoming chapter meeting
            const res = await window.ApiClient.request('fetchWithFilters', {
                table: 'admin_event_create',
                order_by: { sno: 'DESC' },
                pagination: { limit: 1 }
            });

            const meetingCard = document.getElementById('next-meeting-card');
            if (res && res.status && res.data && res.data.length > 0) {
                const m = res.data[0];
                this.currentMeeting = m;
                document.getElementById('meeting-title').textContent = m.event_name || 'Weekly Chapter Meeting';
                document.getElementById('meeting-date').textContent = window.AppConfig.formatDate(m.event_date);
                document.getElementById('meeting-time').textContent = m.event_time || '07:30 AM';
                document.getElementById('meeting-venue').textContent = m.event_location || 'Chapter Venue';
                meetingCard.classList.remove('d-none');
            } else {
                // Fallback meeting display
                document.getElementById('meeting-title').textContent = 'Upcoming Weekly Chapter Meeting';
                document.getElementById('meeting-date').textContent = 'Every Wednesday';
                document.getElementById('meeting-time').textContent = '07:30 AM';
                document.getElementById('meeting-venue').textContent = 'Chapter Meeting Hall';
                meetingCard.classList.remove('d-none');
            }

            // Check if member already recorded attendance
            this.checkCurrentAttendance();
        },

        checkCurrentAttendance: async function () {
            const u = this.currentUser;
            if (!u) return;

            const res = await window.ApiClient.request('fetchWithFilters', {
                table: 'notification',
                where: { user_id: u.sno, notification_type: 'attendance' },
                order_by: { sno: 'DESC' },
                pagination: { limit: 1 }
            });

            if (res && res.status && Array.isArray(res.data) && res.data.length > 0) {
                const notif = res.data[0];
                this.currentMeetingNotification = notif;
                const statusBadge = document.getElementById('attendance-current-status');
                if (statusBadge && notif.attend_status) {
                    const st = notif.attend_status.toLowerCase();
                    if (st === 'present' || st === 'attending') {
                        statusBadge.textContent = 'Attending ✅';
                        statusBadge.className = 'badge bg-success px-3 py-2';
                    } else if (st === 'substitute') {
                        statusBadge.textContent = `Substitute: ${notif.attend_remark || 'Representative'} 👤`;
                        statusBadge.className = 'badge bg-warning text-dark px-3 py-2';
                    } else if (st === 'absent') {
                        statusBadge.textContent = `Absent: ${notif.attend_remark || 'Not Attending'} ❌`;
                        statusBadge.className = 'badge bg-secondary px-3 py-2';
                    }
                }
            }
        },

        markAttendance: async function (status, reasonOrSubstitute = '') {
            const u = this.currentUser;
            if (!u) return;

            const today = new Date().toISOString().split('T')[0];
            let res;

            if (this.currentMeetingNotification && this.currentMeetingNotification.sno) {
                // Update existing record
                res = await window.ApiClient.request('update', {
                    attend_status: status,
                    attend_remark: reasonOrSubstitute
                }, {
                    table: 'notification',
                    id: this.currentMeetingNotification.sno,
                    where: { sno: this.currentMeetingNotification.sno }
                });
            } else {
                // Insert new record
                res = await window.ApiClient.request('insert', {
                    user_id: u.sno,
                    notification_type: 'attendance',
                    attend_status: status,
                    attend_remark: reasonOrSubstitute,
                    date: today
                }, { table: 'notification' });
            }

            if (res && res.status) {
                this.showToast(`Attendance updated to ${status}!`);
                const statusBadge = document.getElementById('attendance-current-status');
                if (statusBadge) {
                    if (status.toLowerCase() === 'present') {
                        statusBadge.textContent = 'Attending ✅';
                        statusBadge.className = 'badge bg-success px-3 py-2';
                    } else if (status.toLowerCase() === 'substitute') {
                        statusBadge.textContent = `Substitute: ${reasonOrSubstitute || 'Rep'} 👤`;
                        statusBadge.className = 'badge bg-warning text-dark px-3 py-2';
                    } else {
                        statusBadge.textContent = `Absent: ${reasonOrSubstitute || 'Not Attending'} ❌`;
                        statusBadge.className = 'badge bg-secondary px-3 py-2';
                    }
                }
                this.checkCurrentAttendance();
            } else {
                this.showToast(res ? res.message : 'Could not record attendance', 'error');
            }
        },

        // ─── ALL CHAPTER MEMBERS (FOR SELECTORS & DIRECTORY) ────────────────────
        loadAllMembers: async function () {
            const u = this.currentUser;
            const res = await window.ApiClient.request('fetchWithFilters', {
                table: 'user',
                where: {
                    status: '1'
                },
                order_by: { name: 'ASC' }
            });

            if (res && res.status && Array.isArray(res.data)) {
                // Filter out current user for slips
                this.allMembers = res.data;
                this.populateMemberDropdowns();
            }
        },

        populateMemberDropdowns: function () {
            const u = this.currentUser;
            const currentId = u ? parseInt(u.sno) : 0;
            const otherMembers = this.allMembers.filter(m => parseInt(m.sno) !== currentId);

            const dropdownSelectors = [
                'punch-ref-partner',
                'punch-p2p-partner',
                'punch-tyfcb-partner',
                'punch-test-partner'
            ];

            dropdownSelectors.forEach(id => {
                const el = document.getElementById(id);
                if (!el) return;
                el.innerHTML = '<option value="">-- Select Member --</option>';
                otherMembers.forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m.sno;
                    opt.textContent = `${m.name} (${m.company_name || m.company || 'Member'})`;
                    el.appendChild(opt);
                });
            });
        },

        // ─── PUNCHING ENGINE ────────────────────────────────────────────────────
        punchReferral: async function (formData) {
            const u = this.currentUser;
            const urgency = parseInt(formData.urgency, 10) || 5;
            const ratingStr = urgency >= 7 ? 'HOT' : (urgency <= 3 ? 'COLD' : 'WARM');
            const clientName = (formData.client_name || '').trim();
            const clientAddress = (formData.client_address || '').trim();
            const combinedAddress = clientAddress ? `${clientName} - ${clientAddress}` : clientName;

            const payload = {
                user_id: parseInt(u.sno, 10),
                referral_user_id: [parseInt(formData.partner_id, 10)],
                referral_type: formData.type || 'Inside',
                referral_status: formData.status || 'Request Accepted',
                name: clientName,
                mobile: formData.client_phone || '',
                email: formData.client_email || '',
                address: combinedAddress || clientName || 'N/A',
                comment: formData.remarks || formData.remark || '',
                referral_hot_rating: `${ratingStr} (${urgency}/10)`,
                date: new Date().toISOString().split('T')[0]
            };

            const res = await window.ApiClient.request('insert_referral', payload);
            if (res && res.status) {
                this.showToast('Referral punched successfully! Partner notified.');
                this.loadDashboard();
                this.loadSlipsHistory();
                return true;
            } else {
                this.showToast(res ? res.message : 'Failed to punch referral', 'error');
                return false;
            }
        },

        punchMeeting: async function (formData) {
            const u = this.currentUser;
            const meetingDate = formData.date || new Date().toISOString().split('T')[0];
            const payload = {
                user_id: parseInt(u.sno, 10),
                with_user_id: [parseInt(formData.partner_id, 10)],
                initiated_by: formData.initiated_by || 'Myself',
                location: formData.location || 'In-Person',
                meeting_date: meetingDate,
                agenda: formData.agenda || '1-to-1 Discussion',
                meeting_summary: formData.meeting_summary || formData.agenda || '',
                date: new Date().toISOString().split('T')[0]
            };

            let res;
            if (formData.imageFile) {
                const fd = new FormData();
                fd.append('image', formData.imageFile);
                res = await window.ApiClient.requestMultipart('insert_meeting', fd, { data: payload });
            } else {
                payload.image = '';
                res = await window.ApiClient.request('insert_meeting', payload);
            }

            if (res && res.status) {
                this.showToast('1-to-1 Meeting recorded! Email sent to partner.');
                this.loadDashboard();
                this.loadSlipsHistory();
                return true;
            } else {
                this.showToast(res ? res.message : 'Failed to record meeting', 'error');
                return false;
            }
        },

        punchTYFCB: async function (formData) {
            const u = this.currentUser;
            const payload = {
                user_id: parseInt(u.sno, 10),
                given_user_id: [parseInt(formData.partner_id, 10)],
                amount: parseFloat(formData.amount) || 0,
                business_category: formData.business_type || formData.business_category || 'New Business',
                referral_type: formData.referral_type || 'Inside',
                description: formData.remarks || formData.description || '',
                date: formData.date || new Date().toISOString().split('T')[0],
                status: 0
            };

            const res = await window.ApiClient.request('insert_thankyou', payload);
            if (res && res.status) {
                this.showToast('Thank You Note (TYFCB) submitted for receiver approval!');
                this.loadDashboard();
                this.loadSlipsHistory();
                return true;
            } else {
                this.showToast(res ? res.message : 'Failed to punch TYFCB', 'error');
                return false;
            }
        },

        punchTestimonial: async function (formData) {
            const u = this.currentUser;
            const payload = {
                user_id: parseInt(u.sno, 10),
                member_id: parseInt(formData.partner_id, 10),
                message: (formData.message || '').trim(),
                date: new Date().toISOString().split('T')[0]
            };

            const res = await window.ApiClient.request('insert', payload, { table: 'feedback_testimonial' });
            if (res && res.status) {
                this.showToast('Testimonial submitted successfully! Member notified.');
                return true;
            } else {
                this.showToast(res ? res.message : 'Failed to submit testimonial', 'error');
                return false;
            }
        },

        registerVisitor: async function (formData) {
            const u = this.currentUser;
            const payload = {
                join_referral_id: u.referral_code || String(u.sno),
                name: formData.name,
                email: formData.email || '',
                mobile: formData.phone || formData.mobile || '',
                business_name: formData.company || formData.business_name || '',
                business_category: formData.category || formData.business_category || '',
                business_website: '',
                business_year: '',
                business_address: '',
                koi_group_ke_member_ho: 'No',
                payment_screenshot: '',
                date: formData.visit_date || new Date().toISOString().split('T')[0],
                status: 0
            };

            const res = await window.ApiClient.request('insert', payload, { table: 'visitor' });
            if (res && res.status) {
                this.showToast('Visitor registered successfully!');
                return true;
            } else {
                this.showToast(res ? res.message : 'Failed to register visitor', 'error');
                return false;
            }
        },

        // ─── SLIPS & BUSINESS LEDGER (Matching Flutter Slips, P2P & TYFCB) ────
        rawReferralsGiven: [],
        rawReferralsReceived: [],
        currentRefGivenFilter: 'all',
        currentRefRecFilter: 'all',
        rawMeetingsWithMe: [],
        rawMeetingsByMe: [],
        currentMeetingSubTab: 'with_me',
        rawTyfcbGiven: [],
        rawTyfcbReceived: [],
        currentTyfcbSubTab: 'given',
        currentTyfcbFilter: 'all',
        rawAppreciationsGiven: [],
        rawAppreciationsReceived: [],
        currentAppSubTab: 'received',
        rawVisitors: [],
        currentFormattedSlipText: '',

        loadSlipsHistory: async function () {
            const u = this.currentUser;
            if (!u) return;

            // 1. Load Referrals Given
            const refGivenRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'referral',
                where: { user_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawReferralsGiven = refGivenRes.data || [];
            const elRefGivenTab = document.getElementById('count-ref-given-tab');
            if (elRefGivenTab) elRefGivenTab.textContent = this.rawReferralsGiven.length;
            this.updateReferralSummaryAndRender('given');

            // 2. Load Referrals Received
            const refReceivedRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'referral',
                where: { referral_user_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawReferralsReceived = refReceivedRes.data || [];
            const elRefRecTab = document.getElementById('count-ref-received-tab');
            if (elRefRecTab) elRefRecTab.textContent = this.rawReferralsReceived.length;
            this.updateReferralSummaryAndRender('received');

            // 3. Load 1-to-1 Meetings Logged by Me
            const meetingsByMeRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'meeting_one_to_one',
                where: { user_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawMeetingsByMe = meetingsByMeRes.data || [];

            // 4. Load 1-to-1 Meetings Logged with Me
            const meetingsWithMeRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'meeting_one_to_one',
                where: { with_user_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawMeetingsWithMe = meetingsWithMeRes.data || [];

            // Update meeting badge counters
            const elCountWithMe = document.getElementById('count-meetings-with-me');
            if (elCountWithMe) elCountWithMe.textContent = this.rawMeetingsWithMe.length;
            const elCountByMe = document.getElementById('count-meetings-by-me');
            if (elCountByMe) elCountByMe.textContent = this.rawMeetingsByMe.length;

            this.renderMeetingsTable();

            // 5. Load TYFCB Given
            const tyfcbGivenRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'thankyou_given',
                where: { user_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawTyfcbGiven = tyfcbGivenRes.data || [];

            // 6. Load TYFCB Received
            const tyfcbRecRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'thankyou_given',
                where: { given_user_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawTyfcbReceived = tyfcbRecRes.data || [];

            // Update TYFCB badge counters
            const elCountTyfcbGiven = document.getElementById('count-tyfcb-given');
            if (elCountTyfcbGiven) elCountTyfcbGiven.textContent = this.rawTyfcbGiven.length;
            const elCountTyfcbRec = document.getElementById('count-tyfcb-received');
            if (elCountTyfcbRec) elCountTyfcbRec.textContent = this.rawTyfcbReceived.length;

            this.renderTYFCBTable();

            // 7. Load Product Appreciations / Testimonials Given
            const appGivenRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'feedback_testimonial',
                where: { user_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawAppreciationsGiven = appGivenRes.data || [];

            // 8. Load Product Appreciations / Testimonials Received
            const appRecRes = await window.ApiClient.request('fetchWithFilters', {
                table: 'feedback_testimonial',
                where: { member_id: u.sno },
                order_by: { field: 'sno', direction: 'DESC' }
            });
            this.rawAppreciationsReceived = appRecRes.data || [];

            const elCountAppRec = document.getElementById('count-app-received');
            if (elCountAppRec) elCountAppRec.textContent = this.rawAppreciationsReceived.length;
            const elCountAppGiven = document.getElementById('count-app-given');
            if (elCountAppGiven) elCountAppGiven.textContent = this.rawAppreciationsGiven.length;

            this.renderAppreciationsTable();
        },

        setReferralFilter: function (direction, filter) {
            if (direction === 'given') {
                this.currentRefGivenFilter = filter;
                ['all', 'converted', 'pipeline'].forEach(f => {
                    document.getElementById(`filter-ref-given-${f}`)?.classList.toggle('active', f === filter);
                });
            } else {
                this.currentRefRecFilter = filter;
                ['all', 'converted', 'pipeline'].forEach(f => {
                    document.getElementById(`filter-ref-rec-${f}`)?.classList.toggle('active', f === filter);
                });
            }
            this.updateReferralSummaryAndRender(direction);
        },

        updateReferralSummaryAndRender: function (direction) {
            const raw = direction === 'given' ? this.rawReferralsGiven : this.rawReferralsReceived;
            const filter = direction === 'given' ? this.currentRefGivenFilter : this.currentRefRecFilter;
            const prefix = direction === 'given' ? 'given' : 'rec';

            const won = raw.filter(r => r.status == 1).length;
            const pending = raw.length - won;
            const rate = raw.length > 0 ? Math.round((won / raw.length) * 100) : 0;

            const elAll = document.getElementById(`count-ref-${prefix}-all`);
            if (elAll) elAll.textContent = raw.length;
            const elConv = document.getElementById(`count-ref-${prefix}-converted`);
            if (elConv) elConv.textContent = won;
            const elPipe = document.getElementById(`count-ref-${prefix}-pipeline`);
            if (elPipe) elPipe.textContent = pending;

            const elRate = document.getElementById(`ref-${prefix}-conv-rate`);
            if (elRate) elRate.textContent = `${rate}%`;
            const elSummary = document.getElementById(`ref-${prefix}-conv-summary`);
            if (elSummary) elSummary.textContent = `${won} Won • ${pending} Pending`;

            let filtered = raw;
            if (filter === 'converted') filtered = raw.filter(r => r.status == 1);
            else if (filter === 'pipeline') filtered = raw.filter(r => r.status != 1);

            if (direction === 'given') {
                this.renderReferralsGivenTable(filtered);
            } else {
                this.renderReferralsReceivedTable(filtered);
            }
        },

        setTyfcbFilter: function (filter) {
            this.currentTyfcbFilter = filter;
            ['all', 'referral', 'direct'].forEach(f => {
                document.getElementById(`filter-tyfcb-${f}`)?.classList.toggle('active', f === filter);
            });
            this.renderTYFCBTable();
        },

        toggleMeetingSubTab: function (subTab) {
            this.currentMeetingSubTab = subTab;
            const btnWithMe = document.getElementById('subtab-meetings-with-me');
            const btnByMe = document.getElementById('subtab-meetings-by-me');

            if (subTab === 'with_me') {
                btnWithMe?.classList.add('active');
                btnByMe?.classList.remove('active');
            } else {
                btnByMe?.classList.add('active');
                btnWithMe?.classList.remove('active');
            }
            this.renderMeetingsTable();
        },

        toggleTyfcbSubTab: function (subTab) {
            this.currentTyfcbSubTab = subTab;
            const btnGiven = document.getElementById('subtab-tyfcb-given');
            const btnRec = document.getElementById('subtab-tyfcb-received');
            const headerEl = document.getElementById('tyfcb-partner-header');

            if (subTab === 'given') {
                btnGiven?.classList.add('active');
                btnRec?.classList.remove('active');
                if (headerEl) headerEl.textContent = 'Given To';
            } else {
                btnRec?.classList.add('active');
                btnGiven?.classList.remove('active');
                if (headerEl) headerEl.textContent = 'Received From';
            }
            this.renderTYFCBTable();
        },

        toggleAppreciationSubTab: function (subTab) {
            this.currentAppSubTab = subTab;
            const btnRec = document.getElementById('subtab-app-received');
            const btnGiven = document.getElementById('subtab-app-given');
            const headerEl = document.getElementById('app-partner-header');

            if (subTab === 'received') {
                btnRec?.classList.add('active');
                btnGiven?.classList.remove('active');
                if (headerEl) headerEl.textContent = 'Received From';
            } else {
                btnGiven?.classList.add('active');
                btnRec?.classList.remove('active');
                if (headerEl) headerEl.textContent = 'Given To';
            }
            this.renderAppreciationsTable();
        },

        renderAppreciationsTable: function () {
            const tbody = document.getElementById('table-appreciations-body');
            if (!tbody) return;
            const data = this.currentAppSubTab === 'received' ? this.rawAppreciationsReceived : this.rawAppreciationsGiven;

            if (!data.length) {
                tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-4">No product appreciations recorded (${this.currentAppSubTab === 'received' ? 'Received' : 'Given'}).</td></tr>`;
                return;
            }
            tbody.innerHTML = data.map(a => {
                const partnerId = this.currentAppSubTab === 'received' ? a.user_id : a.member_id;
                const partner = (this.allMembers && this.allMembers.find(mem => parseInt(mem.sno) === parseInt(partnerId))) || { name: 'Member #' + partnerId };
                return `
                    <tr>
                        <td>${window.AppConfig.formatDate(a.date)}</td>
                        <td><strong>${this.escapeHtml(partner.name)}</strong></td>
                        <td>${this.escapeHtml(a.message || '-')}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="App.openViewSlipModal('appreciation', ${a.sno})">
                                <i class="ri-eye-line"></i> View
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        },

        renderReferralsGivenTable: function (data) {
            const tbody = document.getElementById('table-referrals-given-body');
            if (!tbody) return;
            if (!data.length) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">No referrals given yet.</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(r => {
                const partner = (this.allMembers && this.allMembers.find(m => parseInt(m.sno) === parseInt(r.referral_user_id))) || { name: 'Member #' + r.referral_user_id };
                const clientInfo = r.address || r.name || 'N/A';
                const clientPhone = r.mobile || '';
                const note = r.comment || r.remark || '-';
                return `
                    <tr>
                        <td>${window.AppConfig.formatDate(r.date)}</td>
                        <td><strong>${partner.name}</strong></td>
                        <td>${clientInfo}<br><small class="text-muted">${clientPhone}</small></td>
                        <td><span class="badge ${r.referral_type === 'Inside' ? 'bg-primary' : 'bg-info'}">${r.referral_type || 'Inside'}</span></td>
                        <td>${note}</td>
                        <td><span class="badge ${r.status == 1 ? 'bg-success' : 'bg-warning'}">${r.status == 1 ? 'Closed' : 'In Progress'}</span></td>
                        <td>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="App.openViewSlipModal('referral', ${r.sno})">
                                    <i class="ri-eye-line"></i> View
                                </button>
                                <button class="btn btn-sm btn-outline-success py-0 px-2" onclick="App.openShareSlipModal('referral', ${r.sno})">
                                    <i class="ri-whatsapp-line"></i> Share
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        },

        renderReferralsReceivedTable: function (data) {
            const tbody = document.getElementById('table-referrals-received-body');
            if (!tbody) return;
            if (!data.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No referrals received yet.</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(r => {
                const partner = (this.allMembers && this.allMembers.find(m => parseInt(m.sno) === parseInt(r.user_id))) || { name: 'Member #' + r.user_id };
                const clientInfo = r.address || r.name || 'N/A';
                const clientPhone = r.mobile || '';
                const note = r.comment || r.remark || '-';
                return `
                    <tr>
                        <td>${window.AppConfig.formatDate(r.date)}</td>
                        <td><strong>${partner.name}</strong></td>
                        <td>${clientInfo}<br><small class="text-muted">${clientPhone}</small></td>
                        <td>${note}</td>
                        <td><span class="badge ${r.status == 1 ? 'bg-success' : 'bg-warning'}">${r.status == 1 ? 'Closed' : 'In Progress'}</span></td>
                        <td>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-dark py-0 px-2" onclick="App.openViewSlipModal('referral', ${r.sno})">
                                    <i class="ri-eye-line"></i> View
                                </button>
                                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="App.openUpdateStatusModal(${r.sno}, '${r.status || '0'}')">
                                    Update
                                </button>
                                <button class="btn btn-sm btn-outline-success py-0 px-2" onclick="App.openShareSlipModal('referral', ${r.sno})">
                                    <i class="ri-whatsapp-line"></i> Share
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        },

        resolveImageFieldUrl: function (imgVal) {
            if (!imgVal) return '';
            let raw = String(imgVal).trim();
            if (!raw || raw === 'null' || raw === '[]') return '';
            if (raw.startsWith('[')) {
                try {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed) && parsed.length > 0 && parsed[0]) {
                        raw = String(parsed[0]).trim();
                    } else {
                        return '';
                    }
                } catch (e) {
                    return '';
                }
            }
            return window.AppConfig.getFullImageUrl(raw, '');
        },

        renderMeetingsTable: function () {
            const tbody = document.getElementById('table-meetings-body');
            if (!tbody) return;
            const data = this.currentMeetingSubTab === 'with_me' ? this.rawMeetingsWithMe : this.rawMeetingsByMe;

            if (!data.length) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">No 1-to-1 meetings recorded (${this.currentMeetingSubTab === 'with_me' ? 'Logged with me' : 'Logged by me'}).</td></tr>`;
                return;
            }
            tbody.innerHTML = data.map(m => {
                const partnerId = this.currentMeetingSubTab === 'with_me' ? m.user_id : (m.with_user_id || m.meeting_user_id);
                const partner = (this.allMembers && this.allMembers.find(mem => parseInt(mem.sno) === parseInt(partnerId))) || { name: 'Member #' + partnerId };
                const topics = m.agenda || m.meeting_summary || m.topics || '-';
                const thumbUrl = this.resolveImageFieldUrl(m.image);
                return `
                    <tr>
                        <td>${window.AppConfig.formatDate(m.meeting_date || m.date)}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                ${thumbUrl ? `<a href="${thumbUrl}" target="_blank" title="View Meeting Photo"><img src="${thumbUrl}" alt="Meeting" class="rounded-2 border flex-shrink-0" style="width:36px;height:36px;object-fit:cover;" onerror="this.style.display='none'"></a>` : ''}
                                <strong>${this.escapeHtml(partner.name)}</strong>
                            </div>
                        </td>
                        <td>${this.escapeHtml(m.location || 'In-Person')}</td>
                        <td>${this.escapeHtml(topics)}</td>
                        <td><span class="badge bg-success">Recorded ✅</span></td>
                        <td>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="App.openViewSlipModal('meeting', ${m.sno})">
                                    <i class="ri-eye-line"></i> View
                                </button>
                                <button class="btn btn-sm btn-outline-success py-0 px-2" onclick="App.openShareSlipModal('meeting', ${m.sno})">
                                    <i class="ri-whatsapp-line"></i> Share
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        },

        renderTYFCBTable: function () {
            const tbody = document.getElementById('table-tyfcb-body');
            if (!tbody) return;
            const rawData = this.currentTyfcbSubTab === 'given' ? this.rawTyfcbGiven : this.rawTyfcbReceived;

            const isFromReferral = (t) => {
                const cat = (t.business_category || t.business_type || '').toLowerCase();
                return cat.includes('referral') || t.referral_id;
            };
            const refCount = rawData.filter(isFromReferral).length;
            const directCount = rawData.length - refCount;

            const elAll = document.getElementById('count-tyfcb-filter-all');
            if (elAll) elAll.textContent = rawData.length;
            const elRef = document.getElementById('count-tyfcb-filter-ref');
            if (elRef) elRef.textContent = refCount;
            const elDir = document.getElementById('count-tyfcb-filter-direct');
            if (elDir) elDir.textContent = directCount;

            let data = rawData;
            if (this.currentTyfcbFilter === 'referral') data = rawData.filter(isFromReferral);
            else if (this.currentTyfcbFilter === 'direct') data = rawData.filter(t => !isFromReferral(t));

            if (!data.length) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-muted py-4">No TYFCB notes recorded (${this.currentTyfcbSubTab === 'given' ? 'Given' : 'Received'}).</td></tr>`;
                return;
            }
            tbody.innerHTML = data.map(t => {
                const partnerId = this.currentTyfcbSubTab === 'given' ? t.given_user_id : t.user_id;
                const partner = (this.allMembers && this.allMembers.find(mem => parseInt(mem.sno) === parseInt(partnerId))) || { name: 'Member #' + partnerId };
                const bType = t.business_category || t.business_type || 'New Business';
                const desc = t.description || t.remark || '-';
                return `
                    <tr>
                        <td>${window.AppConfig.formatDate(t.date)}</td>
                        <td><strong>${partner.name}</strong></td>
                        <td class="fw-bold text-success">${window.AppConfig.formatCurrency(t.amount)}</td>
                        <td><span class="badge bg-light text-dark border">${bType}</span></td>
                        <td>${desc}</td>
                        <td>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="App.openViewSlipModal('tyfcb', ${t.sno})">
                                    <i class="ri-eye-line"></i> View
                                </button>
                                <button class="btn btn-sm btn-outline-success py-0 px-2" onclick="App.openShareSlipModal('tyfcb', ${t.sno})">
                                    <i class="ri-whatsapp-line"></i> Share
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        },

        openUpdateStatusModal: function (refId, currentStatus) {
            document.getElementById('modal-update-ref-id').value = refId;
            document.getElementById('modal-update-ref-status').value = currentStatus;
            const modal = new bootstrap.Modal(document.getElementById('updateReferralModal'));
            modal.show();
        },

        submitReferralStatusUpdate: async function () {
            const refId = document.getElementById('modal-update-ref-id').value;
            const newStatus = document.getElementById('modal-update-ref-status').value;

            const res = await window.ApiClient.request('update', {
                status: newStatus
            }, {
                table: 'referral',
                where: { sno: refId }
            });

            if (res && res.status) {
                this.showToast('Referral status updated successfully!');
                bootstrap.Modal.getInstance(document.getElementById('updateReferralModal')).hide();
                this.loadSlipsHistory();
            } else {
                this.showToast(res ? res.message : 'Could not update status', 'error');
            }
        },

        // ─── VISITORS MANAGEMENT (Matching Flutter VisitorsView) ─────────────────
        loadVisitors: async function () {
            const u = this.currentUser;
            if (!u) return;

            const refId = u.referral_code || String(u.sno);
            const res = await window.ApiClient.request('fetchWithFilters', {
                table: 'visitor',
                where: { join_referral_id: refId },
                order_by: { sno: 'DESC' },
                pagination: { limit: 100 }
            });

            this.rawVisitors = (res && res.status && Array.isArray(res.data)) ? res.data : [];
            this.renderVisitorsTable(this.rawVisitors);

            const badge = document.getElementById('visitor-count-badge');
            if (badge) badge.textContent = this.rawVisitors.length;
        },

        renderVisitorsTable: function (data) {
            const tbody = document.getElementById('table-visitors-body');
            if (!tbody) return;

            if (!data.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No visitors registered yet. Click "Invite / Register Visitor" to bring guests.</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(v => {
                const phone = v.mobile || v.phone || '';
                const email = v.email || '';
                const comp = v.business_name || v.company || '-';
                const cat = v.business_category || v.category || '-';
                const waFollowupText = encodeURIComponent(`Hello ${v.name}! Thank you for your interest in attending our upcoming BLF Business Leaders Forum chapter meeting. Looking forward to seeing you there!`);
                const waUrl = phone ? `https://wa.me/91${phone.replace(/\D/g, '')}?text=${waFollowupText}` : '#';

                return `
                    <tr>
                        <td>${window.AppConfig.formatDate(v.date)}</td>
                        <td><strong>${v.name}</strong></td>
                        <td>${comp}<br><small class="text-muted">${cat}</small></td>
                        <td>${phone}<br><small class="text-muted">${email}</small></td>
                        <td><span class="badge ${v.status == 1 ? 'bg-success' : 'bg-primary'}">${v.status == 1 ? 'Attended ✅' : 'Registered / Invited'}</span></td>
                        <td>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="App.openViewSlipModal('visitor', ${v.sno})">
                                    <i class="ri-eye-line"></i> View
                                </button>
                                ${phone ? `
                                    <a href="${waUrl}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" title="WhatsApp Follow-up">
                                        <i class="ri-whatsapp-line"></i> Follow-up
                                    </a>
                                ` : ''}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        },

        // ─── VIEW PUNCH DATA MODAL ─────────────────────────────────────────────
        escapeHtml: function (val) {
            if (val === null || val === undefined) return '';
            return String(val)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },

        renderDetailField: function (label, value, colClass = 'col-md-6') {
            const displayVal = (value !== null && value !== undefined && String(value).trim() !== '')
                ? this.escapeHtml(value)
                : '<span class="text-muted">-</span>';
            return `
                <div class="${colClass}">
                    <div class="p-3 bg-light rounded-3 border h-100">
                        <div class="text-muted text-uppercase fw-bold mb-1" style="font-size: 11px; letter-spacing: 0.4px;">${this.escapeHtml(label)}</div>
                        <div class="fw-semibold text-dark" style="font-size: 14px; word-break: break-word;">${displayVal}</div>
                    </div>
                </div>
            `;
        },

        openViewSlipModal: function (type, itemId) {
            const u = this.currentUser;
            let item = null;
            let isGivenOrByMe = true;

            if (type === 'referral') {
                item = this.rawReferralsGiven.find(r => parseInt(r.sno) === parseInt(itemId));
                if (!item) {
                    item = this.rawReferralsReceived.find(r => parseInt(r.sno) === parseInt(itemId));
                    isGivenOrByMe = false;
                }
            } else if (type === 'meeting') {
                item = this.rawMeetingsByMe.find(m => parseInt(m.sno) === parseInt(itemId));
                if (!item) {
                    item = this.rawMeetingsWithMe.find(m => parseInt(m.sno) === parseInt(itemId));
                    isGivenOrByMe = false;
                }
            } else if (type === 'tyfcb') {
                item = this.rawTyfcbGiven.find(t => parseInt(t.sno) === parseInt(itemId));
                if (!item) {
                    item = this.rawTyfcbReceived.find(t => parseInt(t.sno) === parseInt(itemId));
                    isGivenOrByMe = false;
                }
            } else if (type === 'visitor') {
                item = this.rawVisitors.find(v => parseInt(v.sno) === parseInt(itemId));
            } else if (type === 'appreciation') {
                item = this.rawAppreciationsGiven.find(a => parseInt(a.sno) === parseInt(itemId));
                if (!item) {
                    item = this.rawAppreciationsReceived.find(a => parseInt(a.sno) === parseInt(itemId));
                    isGivenOrByMe = false;
                }
            }

            if (!item) return;

            const findMember = (id) => {
                const mem = this.allMembers && this.allMembers.find(m => parseInt(m.sno) === parseInt(id));
                if (!mem) return `Member #${id || '-'}`;
                const comp = mem.business_name || mem.company_name || mem.company || '';
                return comp ? `${mem.name} (${comp})` : mem.name;
            };

            let badge = 'PUNCH DETAILS';
            let title = 'Record Details';
            let fieldsHtml = '';
            const shareBtn = document.getElementById('view-slip-share-btn');

            if (type === 'referral') {
                badge = isGivenOrByMe ? 'REFERRAL GIVEN' : 'REFERRAL RECEIVED';
                const partnerId = isGivenOrByMe ? item.referral_user_id : item.user_id;
                const partnerName = findMember(partnerId);
                title = `${isGivenOrByMe ? 'To' : 'From'}: ${partnerName}`;
                fieldsHtml = `
                    <div class="row g-3">
                        ${this.renderDetailField('Date', window.AppConfig.formatDate(item.date))}
                        ${this.renderDetailField(isGivenOrByMe ? 'Given To' : 'Received From', partnerName)}
                        ${this.renderDetailField('Referral Type', item.referral_type || 'Inside')}
                        ${this.renderDetailField('Hot Rating / Urgency', item.referral_hot_rating || 'WARM')}
                        ${this.renderDetailField('Referral Status', item.status == 1 ? 'Closed' : 'In Progress')}
                        ${this.renderDetailField('Card / Intro Status', item.referral_status || '-')}
                        ${this.renderDetailField('Prospect / Client Name', item.name || '-')}
                        ${this.renderDetailField('Client Mobile', item.mobile || '-')}
                        ${this.renderDetailField('Client Email', item.email || '-')}
                        ${this.renderDetailField('Client Address', item.address || '-')}
                        ${this.renderDetailField('Remarks / Comments', item.comment || item.remark || '-', 'col-12')}
                    </div>
                `;
            } else if (type === 'meeting') {
                badge = isGivenOrByMe ? '1-TO-1 MEETING (LOGGED BY ME)' : '1-TO-1 MEETING (LOGGED WITH ME)';
                const partnerId = isGivenOrByMe ? (item.with_user_id || item.meeting_user_id) : item.user_id;
                const partnerName = findMember(partnerId);
                const meetingImgUrl = this.resolveImageFieldUrl(item.image);
                title = `Meeting with ${partnerName}`;
                fieldsHtml = `
                    <div class="row g-3">
                        ${this.renderDetailField('Meeting Date', window.AppConfig.formatDate(item.meeting_date || item.date))}
                        ${this.renderDetailField('Logged On', window.AppConfig.formatDate(item.date))}
                        ${this.renderDetailField('Meeting Partner', partnerName)}
                        ${this.renderDetailField('Initiated By', item.initiated_by || '-')}
                        ${this.renderDetailField('Location', item.location || 'In-Person')}
                        ${this.renderDetailField('Status', 'Recorded')}
                        ${this.renderDetailField('Agenda / Topics', item.agenda || item.topics || '-', 'col-12')}
                        ${this.renderDetailField('Meeting Summary', item.meeting_summary || '-', 'col-12')}
                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="text-muted text-uppercase fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.4px;">Meeting Photo</div>
                                ${meetingImgUrl ? `
                                    <a href="${meetingImgUrl}" target="_blank" class="d-inline-block">
                                        <img src="${meetingImgUrl}" alt="Meeting Photo" class="img-fluid rounded-3 border shadow-sm" style="max-height: 260px; object-fit: cover;" onerror="this.outerHTML='<span class=\\'text-muted small\\'>Meeting image unavailable</span>'">
                                    </a>
                                ` : '<span class="text-muted small">No meeting image attached</span>'}
                            </div>
                        </div>
                    </div>
                `;
            } else if (type === 'tyfcb') {
                badge = isGivenOrByMe ? 'TYFCB / BAC GIVEN' : 'TYFCB / BAC RECEIVED';
                const partnerId = isGivenOrByMe ? item.given_user_id : item.user_id;
                const partnerName = findMember(partnerId);
                title = `${isGivenOrByMe ? 'Thanking' : 'From'}: ${partnerName}`;
                fieldsHtml = `
                    <div class="row g-3">
                        ${this.renderDetailField('Date', window.AppConfig.formatDate(item.date))}
                        ${this.renderDetailField(isGivenOrByMe ? 'Given To' : 'Received From', partnerName)}
                        ${this.renderDetailField('Closed Business Amount', window.AppConfig.formatCurrency(item.amount))}
                        ${this.renderDetailField('Business Type / Category', item.business_category || item.business_type || 'New Business')}
                        ${this.renderDetailField('Referral Type', item.referral_type || 'Inside')}
                        ${this.renderDetailField('Status', item.status == 1 ? 'Approved / Active' : 'Pending')}
                        ${this.renderDetailField('Description / Remarks', item.description || item.remark || '-', 'col-12')}
                    </div>
                `;
            } else if (type === 'visitor') {
                badge = 'VISITOR RECORD';
                title = item.name || 'Visitor Details';
                fieldsHtml = `
                    <div class="row g-3">
                        ${this.renderDetailField('Visit Date', window.AppConfig.formatDate(item.date))}
                        ${this.renderDetailField('Visitor Name', item.name || '-')}
                        ${this.renderDetailField('Business Name', item.business_name || item.company || '-')}
                        ${this.renderDetailField('Business Category', item.business_category || item.category || '-')}
                        ${this.renderDetailField('Mobile / WhatsApp', item.mobile || item.phone || '-')}
                        ${this.renderDetailField('Email', item.email || '-')}
                        ${this.renderDetailField('Status', item.status == 1 ? 'Attended' : 'Registered / Invited')}
                        ${this.renderDetailField('Invited By', u?.name || 'Member')}
                        ${this.renderDetailField('Business Address', item.business_address || '-', 'col-12')}
                    </div>
                `;
            } else if (type === 'appreciation') {
                badge = isGivenOrByMe ? 'PRODUCT APPRECIATION GIVEN' : 'PRODUCT APPRECIATION RECEIVED';
                const partnerId = isGivenOrByMe ? item.member_id : item.user_id;
                const partnerName = findMember(partnerId);
                title = `${isGivenOrByMe ? 'To' : 'From'}: ${partnerName}`;
                fieldsHtml = `
                    <div class="row g-3">
                        ${this.renderDetailField('Date', window.AppConfig.formatDate(item.date))}
                        ${this.renderDetailField(isGivenOrByMe ? 'Given To' : 'Received From', partnerName)}
                        ${this.renderDetailField('Testimonial / Appreciation Message', item.message || '-', 'col-12')}
                    </div>
                `;
            }

            document.getElementById('view-slip-badge').textContent = badge;
            document.getElementById('view-slip-title').textContent = title;
            document.getElementById('view-slip-body').innerHTML = fieldsHtml;

            if (shareBtn) {
                if (type === 'visitor' || type === 'appreciation') {
                    shareBtn.classList.add('d-none');
                    shareBtn.onclick = null;
                } else {
                    shareBtn.classList.remove('d-none');
                    shareBtn.onclick = () => {
                        bootstrap.Modal.getInstance(document.getElementById('viewSlipModal'))?.hide();
                        this.openShareSlipModal(type, itemId);
                    };
                }
            }

            const modal = new bootstrap.Modal(document.getElementById('viewSlipModal'));
            modal.show();
        },

        // ─── SHARE SLIP VOUCHER MODAL (Matching Flutter slip_png_exporter.dart) ──
        openShareSlipModal: function (type, itemId) {
            const u = this.currentUser;
            let slipItem = null;

            if (type === 'referral') {
                slipItem = this.rawReferralsGiven.find(r => parseInt(r.sno) === parseInt(itemId)) ||
                           this.rawReferralsReceived.find(r => parseInt(r.sno) === parseInt(itemId));
            } else if (type === 'meeting') {
                slipItem = this.rawMeetingsWithMe.find(m => parseInt(m.sno) === parseInt(itemId)) ||
                           this.rawMeetingsByMe.find(m => parseInt(m.sno) === parseInt(itemId));
            } else if (type === 'tyfcb') {
                slipItem = this.rawTyfcbGiven.find(t => parseInt(t.sno) === parseInt(itemId)) ||
                           this.rawTyfcbReceived.find(t => parseInt(t.sno) === parseInt(itemId));
            }

            if (!slipItem) return;

            let badgeTitle = 'BUSINESS SLIP';
            let partnerName = 'Member';
            let dateStr = window.AppConfig.formatDate(slipItem.date || slipItem.meeting_date);
            let detailsHtml = '';
            let waText = '';

            if (type === 'referral') {
                badgeTitle = 'REFERRAL SLIP';
                const partnerId = slipItem.referral_user_id || slipItem.user_id;
                const partner = (this.allMembers && this.allMembers.find(m => parseInt(m.sno) === parseInt(partnerId))) || { name: 'Member #' + partnerId };
                partnerName = partner.name;
                const client = slipItem.address || slipItem.name || 'Client';
                const phone = slipItem.mobile || '-';
                const refType = slipItem.referral_type || 'Inside';
                const notes = slipItem.comment || slipItem.remark || 'Qualified Referral';

                detailsHtml = `
                    <div class="mb-1"><strong>Partner:</strong> ${partnerName}</div>
                    <div class="mb-1"><strong>Prospect / Client:</strong> ${client}</div>
                    <div class="mb-1"><strong>Contact:</strong> ${phone}</div>
                    <div class="mb-1"><strong>Type:</strong> <span class="badge bg-primary">${refType}</span></div>
                    <div><strong>Notes:</strong> ${notes}</div>
                `;

                waText = `*BLF Business Referral Slip* 🤝\n` +
                         `*From:* ${u.name} (${u.company_name || 'BLF'})\n` +
                         `*To:* ${partnerName}\n` +
                         `*Date:* ${dateStr}\n` +
                         `*Client:* ${client} (${phone})\n` +
                         `*Type:* ${refType}\n` +
                         `*Notes:* ${notes}\n\n` +
                         `_Passed via Business Leaders Forum (BLF)_`;

            } else if (type === 'meeting') {
                badgeTitle = '1-TO-1 MEETING SLIP';
                const partnerId = slipItem.with_user_id || slipItem.user_id;
                const partner = (this.allMembers && this.allMembers.find(m => parseInt(m.sno) === parseInt(partnerId))) || { name: 'Member #' + partnerId };
                partnerName = partner.name;
                const loc = slipItem.location || 'In-Person';
                const topics = slipItem.agenda || slipItem.meeting_summary || slipItem.topics || 'Business Discussion';

                detailsHtml = `
                    <div class="mb-1"><strong>Meeting Partner:</strong> ${partnerName}</div>
                    <div class="mb-1"><strong>Location:</strong> ${loc}</div>
                    <div><strong>Discussion / Agenda:</strong> ${topics}</div>
                `;

                waText = `*BLF 1-to-1 Meeting Slip* 🤝\n` +
                         `*Initiated By:* ${u.name}\n` +
                         `*Meeting With:* ${partnerName}\n` +
                         `*Date:* ${dateStr}\n` +
                         `*Location:* ${loc}\n` +
                         `*Summary:* ${topics}\n\n` +
                         `_Recorded on Business Leaders Forum (BLF)_`;

            } else if (type === 'tyfcb') {
                badgeTitle = 'TYFCB CLOSED BUSINESS SLIP';
                const partnerId = slipItem.given_user_id || slipItem.user_id;
                const partner = (this.allMembers && this.allMembers.find(m => parseInt(m.sno) === parseInt(partnerId))) || { name: 'Member #' + partnerId };
                partnerName = partner.name;
                const amt = window.AppConfig.formatCurrency(slipItem.amount);
                const cat = slipItem.business_category || slipItem.business_type || 'New Business';
                const desc = slipItem.description || slipItem.remark || 'Thank you for the closed business!';

                detailsHtml = `
                    <div class="mb-1"><strong>Thanking:</strong> ${partnerName}</div>
                    <div class="mb-1"><strong>Amount:</strong> <span class="text-success fw-bold fs-6">${amt}</span></div>
                    <div class="mb-1"><strong>Category:</strong> ${cat}</div>
                    <div><strong>Notes:</strong> ${desc}</div>
                `;

                waText = `*BLF Closed Business Slip (TYFCB)* 💰\n` +
                         `*From:* ${u.name}\n` +
                         `*Thanking:* ${partnerName}\n` +
                         `*Amount:* ${amt}\n` +
                         `*Category:* ${cat}\n` +
                         `*Date:* ${dateStr}\n` +
                         `*Notes:* ${desc}\n\n` +
                         `_Celebrated on Business Leaders Forum (BLF)_`;
            }

            document.getElementById('voucher-type-badge').textContent = badgeTitle;
            document.getElementById('voucher-partner-name').textContent = partnerName;
            document.getElementById('voucher-date-label').textContent = `Date: ${dateStr}`;
            document.getElementById('voucher-content-details').innerHTML = detailsHtml;

            const waBtn = document.getElementById('btn-share-slip-whatsapp');
            if (waBtn) {
                waBtn.href = `https://wa.me/?text=${encodeURIComponent(waText)}`;
            }

            this.currentFormattedSlipText = waText;

            const modal = new bootstrap.Modal(document.getElementById('shareSlipModal'));
            modal.show();
        },

        copySlipText: function () {
            if (!this.currentFormattedSlipText) return;
            navigator.clipboard.writeText(this.currentFormattedSlipText).then(() => {
                this.showToast('Slip text copied to clipboard! Ready to paste into WhatsApp.');
            }).catch(() => {
                this.showToast('Unable to copy text to clipboard', 'error');
            });
        },

        // ─── MEMBER DIRECTORY ───────────────────────────────────────────────────
        renderDirectory: function (members) {
            const grid = document.getElementById('directory-grid');
            if (!grid) return;

            if (!members || !members.length) {
                grid.innerHTML = '<div class="col-12 text-center text-muted py-5">No members found matching your search.</div>';
                return;
            }

            grid.innerHTML = members.map(m => {
                const avatar = window.AppConfig.getFullImageUrl(m.profile_image);
                const phone = (m.phone || m.mobile || '').replace(/[^0-9]/g, '');
                const waLink = phone ? `https://wa.me/91${phone}?text=Hello%20${encodeURIComponent(m.name)},%20connecting%20from%20BLF!` : '#';
                const callLink = phone ? `tel:${phone}` : '#';
                const emailLink = m.email ? `mailto:${m.email}` : '#';

                return `
                    <div class="member-card">
                        <img src="${avatar}" alt="${m.name}" class="member-card-avatar" onerror="this.src='assets/img/default-avatar.svg'">
                        <h4 class="member-card-name">${m.name}</h4>
                        <div class="member-card-company">${m.company_name || m.company || 'BLF Member'}</div>
                        <span class="member-card-category">${m.category || m.business_category || 'Business'}</span>
                        
                        <div class="member-card-actions">
                            <a href="${waLink}" target="_blank" class="member-action-btn whatsapp" title="Chat on WhatsApp">
                                <i class="ri-whatsapp-line"></i> WhatsApp
                            </a>
                            <a href="${callLink}" class="member-action-btn" title="Call">
                                <i class="ri-phone-line"></i> Call
                            </a>
                            <a href="${emailLink}" class="member-action-btn" title="Send Email">
                                <i class="ri-mail-line"></i> Email
                            </a>
                        </div>
                    </div>
                `;
            }).join('');
        },

        filterDirectory: function (query) {
            query = (query || '').toLowerCase().trim();
            if (!query) {
                this.renderDirectory(this.allMembers);
                return;
            }

            const filtered = this.allMembers.filter(m => {
                const name = (m.name || '').toLowerCase();
                const comp = (m.business_name || m.company_name || m.company || '').toLowerCase();
                const cat = (m.business_category || m.category || '').toLowerCase();
                const email = (m.email || '').toLowerCase();
                const grp = (m.group_name || '').toLowerCase();
                return name.includes(query) || comp.includes(query) || cat.includes(query) || email.includes(query) || grp.includes(query);
            });

            this.renderDirectory(filtered);
        },

        // ─── MEMBERSHIP & AUDIT LEDGER ──────────────────────────────────────────
        loadMembershipData: async function () {
            const u = this.currentUser;
            if (!u) return;

            const res = await window.ApiClient.request('subscription_history', {
                token: window.Auth.getToken()
            });

            if (res && res.status) {
                document.getElementById('mem-joining-date').textContent = window.AppConfig.formatDate(res.joining_date);
                document.getElementById('mem-expiry-date').textContent = window.AppConfig.formatDate(res.expiry_date);
                document.getElementById('mem-days-left').textContent = res.days_left !== null ? res.days_left + ' Days' : 'N/A';
                document.getElementById('mem-total-terms').textContent = res.total_terms ?? 1;

                // Render History Ledger
                const historyBody = document.getElementById('membership-history-body');
                if (historyBody && Array.isArray(res.history)) {
                    if (!res.history.length) {
                        historyBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No renewal history recorded.</td></tr>';
                    } else {
                        historyBody.innerHTML = res.history.map((h, idx) => `
                            <tr>
                                <td>Term #${h.term_no || (idx + 1)}</td>
                                <td><span class="badge ${h.type === 'renewed' ? 'bg-success' : 'bg-primary'}">${h.type.toUpperCase()}</span></td>
                                <td>${window.AppConfig.formatDate(h.start_date)} &rarr; ${window.AppConfig.formatDate(h.end_date)}</td>
                                <td class="text-muted">${window.AppConfig.formatDate(h.recorded_on)}</td>
                            </tr>
                        `).join('');
                    }
                }
            }
        },

        // ─── PROFILE & SETTINGS ─────────────────────────────────────────────────
        populateProfileForm: function () {
            const u = this.currentUser;
            if (!u) return;

            document.getElementById('profile-name').value = u.name || '';
            document.getElementById('profile-email').value = u.email || '';
            document.getElementById('profile-phone').value = u.mobile || u.phone || '';
            document.getElementById('profile-company').value = u.business_name || u.company_name || u.company || '';
            document.getElementById('profile-category').value = u.business_category || u.category || '';
            document.getElementById('profile-address').value = u.business_address || u.address1 || u.address || '';
            document.getElementById('profile-bio').value = u.something_aboutme || u.bio || '';
        },

        saveProfile: async function (formData) {
            const u = this.currentUser;
            if (!u) return;

            const payload = {
                name: formData.name,
                business_address: formData.address,
                something_aboutme: formData.bio
            };

            const res = await window.ApiClient.request('update', payload, {
                table: 'user',
                where: { sno: u.sno }
            });

            if (res && res.status) {
                this.showToast('Profile updated successfully!');
                window.Auth.updateUser(payload);
                this.currentUser = window.Auth.getUser();
                this.renderHeaderAndUser();
            } else {
                this.showToast(res ? res.message : 'Could not update profile', 'error');
            }
        },

        changePassword: async function (oldPass, newPass) {
            const u = this.currentUser;
            if (!u) return false;

            // Step 1: Verify current password using user_login
            const verifyRes = await window.ApiClient.request('user_login', {
                email: u.email,
                password: oldPass
            });

            if (!verifyRes || !verifyRes.status) {
                this.showToast('Current password is incorrect. Please check and try again.', 'error');
                return false;
            }

            // Refresh stored token since user_login issues a fresh api_token
            const newToken = verifyRes.token || (verifyRes.data ? verifyRes.data.api_token : '');
            if (newToken) {
                window.Auth.saveSession(newToken, this.currentUser, this.currentGroup);
            }

            // Step 2: Update password on user record (backend hashes it with BCRYPT)
            const res = await window.ApiClient.request('update', {
                password: newPass
            }, {
                table: 'user',
                where: { sno: u.sno }
            });

            if (res && res.status) {
                this.showToast('Password changed successfully!');
                return true;
            } else {
                this.showToast(res ? res.message : 'Could not change password. Please try again.', 'error');
                return false;
            }
        },

        // ─── TOAST NOTIFICATIONS ────────────────────────────────────────────────
        showToast: function (msg, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toastEl = document.createElement('div');
            toastEl.className = `toast align-items-center text-white ${type === 'error' ? 'bg-danger' : 'bg-success'} border-0 show mb-2`;
            toastEl.setAttribute('role', 'alert');
            toastEl.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="${type === 'error' ? 'ri-error-warning-fill' : 'ri-checkbox-circle-fill'}" style="font-size: 18px;"></i>
                        <span>${msg}</span>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            `;
            container.appendChild(toastEl);
            setTimeout(() => {
                toastEl.remove();
            }, 4000);
        },

        // ─── EVENT HANDLERS SETUP ───────────────────────────────────────────────
        setupEventHandlers: function () {
            // Period Buttons (3M / 6M / 12M)
            document.querySelectorAll('.period-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const months = parseInt(btn.getAttribute('data-period'));
                    const monthSelect = document.getElementById('perf-month-select');
                    if (monthSelect) monthSelect.value = '';
                    this.loadPerformance(months, '');
                });
            });

            // Month Filter Dropdown
            document.getElementById('perf-month-select')?.addEventListener('change', (e) => {
                const specificMonth = e.target.value;
                this.loadPerformance(this.currentPeriod, specificMonth);
            });

            // Clear Month Filter Button
            document.getElementById('btn-clear-month-filter')?.addEventListener('click', () => {
                const monthSelect = document.getElementById('perf-month-select');
                if (monthSelect) monthSelect.value = '';
                this.loadPerformance(this.currentPeriod, '');
            });

            // Attendance Buttons
            document.getElementById('btn-attend-present')?.addEventListener('click', () => {
                this.markAttendance('Present');
            });

            document.getElementById('btn-attend-absent')?.addEventListener('click', () => {
                const modalEl = document.getElementById('absentModal');
                if (modalEl) {
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
            });

            document.getElementById('btn-confirm-absent')?.addEventListener('click', () => {
                const reasonInput = document.getElementById('absent-reason-input');
                const reason = reasonInput ? reasonInput.value.trim() : '';
                if (!reason) {
                    this.showToast('Please specify a reason for absence', 'error');
                    return;
                }
                this.markAttendance('Absent', reason);
                const modalEl = document.getElementById('absentModal');
                if (modalEl) {
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                    reasonInput.value = '';
                }
            });

            document.getElementById('btn-attend-substitute')?.addEventListener('click', () => {
                const modalEl = document.getElementById('substituteModal');
                if (modalEl) {
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
            });

            document.getElementById('btn-confirm-substitute')?.addEventListener('click', () => {
                const nameInput = document.getElementById('substitute-name-input');
                const contactInput = document.getElementById('substitute-contact-input');
                const subName = nameInput ? nameInput.value.trim() : '';
                const subContact = contactInput ? contactInput.value.trim() : '';
                if (!subName) {
                    this.showToast('Please enter the substitute person name', 'error');
                    return;
                }
                const fullDetails = subContact ? `${subName} (${subContact})` : subName;
                this.markAttendance('Substitute', fullDetails);
                const modalEl = document.getElementById('substituteModal');
                if (modalEl) {
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                    if (nameInput) nameInput.value = '';
                    if (contactInput) contactInput.value = '';
                }
            });

            // Search Directory
            document.getElementById('directory-search-input')?.addEventListener('input', (e) => {
                this.filterDirectory(e.target.value);
            });

            // Search Groups
            document.getElementById('groups-search-input')?.addEventListener('input', () => {
                this.renderGroups();
            });

            // Change Password Form Submission
            document.getElementById('form-change-password')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                const oldPass = form.querySelector('#old-password')?.value || '';
                const newPass = form.querySelector('#new-password')?.value || '';

                if (newPass.length < 6) {
                    this.showToast('New password must be at least 6 characters long', 'error');
                    return;
                }

                const ok = await this.changePassword(oldPass, newPass);
                if (ok) {
                    form.reset();
                }
            });

            // Referral Hot Slider Live Label
            document.getElementById('punch-ref-urgency')?.addEventListener('input', (e) => {
                const val = parseInt(e.target.value, 10) || 5;
                const tag = val >= 7 ? 'HOT' : (val <= 3 ? 'COLD' : 'WARM');
                const labelEl = document.getElementById('punch-ref-urgency-label');
                if (labelEl) {
                    labelEl.textContent = `${val} / 10 • ${tag}`;
                }
            });

            // Punch Slips Modal Form Submissions
            document.getElementById('form-punch-referral')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                const ok = await this.punchReferral({
                    partner_id: form.querySelector('#punch-ref-partner').value,
                    type: form.querySelector('input[name="ref-type"]:checked')?.value || 'Inside',
                    status: form.querySelector('input[name="ref-status"]:checked')?.value || 'Request Accepted',
                    client_name: form.querySelector('#punch-ref-name').value,
                    client_phone: form.querySelector('#punch-ref-phone').value,
                    client_email: form.querySelector('#punch-ref-email').value,
                    client_address: form.querySelector('#punch-ref-address')?.value || '',
                    remarks: form.querySelector('#punch-ref-remarks').value,
                    urgency: form.querySelector('#punch-ref-urgency').value
                });
                if (ok) {
                    form.reset();
                    const labelEl = document.getElementById('punch-ref-urgency-label');
                    if (labelEl) labelEl.textContent = '5 / 10 • WARM';
                    bootstrap.Modal.getInstance(document.getElementById('punchModal')).hide();
                }
            });

            document.getElementById('form-punch-meeting')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                const imageInput = form.querySelector('#punch-p2p-image');
                const imageFile = imageInput && imageInput.files ? imageInput.files[0] : null;
                if (imageFile && imageFile.size > 5 * 1024 * 1024) {
                    this.showToast('Meeting image must be less than 5MB', 'error');
                    return;
                }
                const ok = await this.punchMeeting({
                    partner_id: form.querySelector('#punch-p2p-partner').value,
                    initiated_by: form.querySelector('input[name="p2p-initiated-by"]:checked')?.value || 'Myself',
                    date: form.querySelector('#punch-p2p-date').value,
                    location: form.querySelector('#punch-p2p-location').value,
                    agenda: form.querySelector('#punch-p2p-agenda').value,
                    meeting_summary: form.querySelector('#punch-p2p-summary').value,
                    imageFile: imageFile
                });
                if (ok) {
                    form.reset();
                    bootstrap.Modal.getInstance(document.getElementById('punchModal')).hide();
                }
            });

            document.getElementById('form-punch-tyfcb')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                const ok = await this.punchTYFCB({
                    partner_id: form.querySelector('#punch-tyfcb-partner').value,
                    amount: form.querySelector('#punch-tyfcb-amount').value,
                    business_type: form.querySelector('input[name="tyfcb-category"]:checked')?.value || 'New Business',
                    referral_type: form.querySelector('input[name="tyfcb-ref-type"]:checked')?.value || 'Inside',
                    remarks: form.querySelector('#punch-tyfcb-remarks').value
                });
                if (ok) {
                    form.reset();
                    bootstrap.Modal.getInstance(document.getElementById('punchModal')).hide();
                }
            });

            document.getElementById('form-punch-testimonial')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                const ok = await this.punchTestimonial({
                    partner_id: form.querySelector('#punch-test-partner').value,
                    message: form.querySelector('#punch-test-message').value
                });
                if (ok) {
                    form.reset();
                    bootstrap.Modal.getInstance(document.getElementById('punchModal')).hide();
                }
            });

            document.getElementById('form-punch-visitor')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                const ok = await this.registerVisitor({
                    name: form.querySelector('#punch-vis-name').value,
                    company: form.querySelector('#punch-vis-company').value,
                    category: form.querySelector('#punch-vis-category').value,
                    phone: form.querySelector('#punch-vis-phone').value,
                    email: form.querySelector('#punch-vis-email').value,
                    visit_date: form.querySelector('#punch-vis-date').value
                });
                if (ok) {
                    form.reset();
                    bootstrap.Modal.getInstance(document.getElementById('punchModal')).hide();
                }
            });

            // Profile Form
            document.getElementById('form-profile')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                await this.saveProfile({
                    name: form.querySelector('#profile-name').value,
                    company: form.querySelector('#profile-company').value,
                    category: form.querySelector('#profile-category').value,
                    phone: form.querySelector('#profile-phone').value,
                    address: form.querySelector('#profile-address').value,
                    bio: form.querySelector('#profile-bio').value
                });
            });

            // Profile Photo Upload (Matching Flutter ProfileView Camera Pick)
            document.getElementById('profile-avatar-input')?.addEventListener('change', async (e) => {
                const file = e.target.files[0];
                if (!file) return;

                if (file.size > 5 * 1024 * 1024) {
                    this.showToast('Image size must be less than 5MB', 'error');
                    return;
                }

                const formData = new FormData();
                formData.append('profile_image', file);

                this.showToast('Uploading profile picture...');
                const res = await window.ApiClient.requestMultipart('update', formData, {
                    table: 'user',
                    where: { sno: this.currentUser.sno }
                });

                if (res && res.status) {
                    this.showToast('Profile image updated successfully!');
                    // Refresh user profile
                    const refreshed = await window.ApiClient.request('fetch', {}, {
                        table: 'user',
                        where: { sno: this.currentUser.sno }
                    });
                    if (refreshed && refreshed.status && Array.isArray(refreshed.data) && refreshed.data.length > 0) {
                        window.Auth.updateUser(refreshed.data[0]);
                        this.currentUser = window.Auth.getUser();
                        this.renderHeaderAndUser();
                    }
                } else {
                    this.showToast(res ? res.message : 'Could not upload image', 'error');
                }
            });

            // Visitors Page: Register Form Submission
            document.getElementById('form-invite-page-visitor')?.addEventListener('submit', async (e) => {
                e.preventDefault();
                const form = e.target;
                const ok = await this.registerVisitor({
                    name: form.querySelector('#inv-vis-name').value,
                    company: form.querySelector('#inv-vis-company').value,
                    category: form.querySelector('#inv-vis-category').value,
                    phone: form.querySelector('#inv-vis-phone').value,
                    email: form.querySelector('#inv-vis-email').value,
                    visit_date: form.querySelector('#inv-vis-date').value
                });
                if (ok) {
                    form.reset();
                    // Switch to visitors list tab
                    document.getElementById('pill-visitor-list-tab')?.click();
                    this.loadVisitors();
                }
            });

            // Visitors Page: WhatsApp Invite Link Generator
            document.getElementById('btn-generate-wa-invite')?.addEventListener('click', () => {
                const form = document.getElementById('form-invite-page-visitor');
                const guestName = form.querySelector('#inv-vis-name')?.value.trim() || 'Guest';
                const guestPhone = form.querySelector('#inv-vis-phone')?.value.trim() || '';
                const visitDate = form.querySelector('#inv-vis-date')?.value || 'Next Chapter Meeting';
                const u = this.currentUser;

                const msg = `Dear *${guestName}*,\n\n` +
                            `You are cordially invited as our special business guest to attend the *Business Leaders Forum (BLF)* weekly chapter meeting on *${visitDate}* at *07:30 AM*.\n\n` +
                            `Connect with over 40+ leading business owners, CEOs, and professionals to expand your commercial network.\n\n` +
                            `Invited by: *${u.name}* (${u.company_name || 'BLF Member'})\n` +
                            `Chapter: *${this.currentGroup?.name || 'Business Leaders Forum'}*\n\n` +
                            `Please confirm your attendance. Looking forward to welcoming you!`;

                const cleanPhone = guestPhone.replace(/\D/g, '');
                const waUrl = cleanPhone ? `https://wa.me/91${cleanPhone}?text=${encodeURIComponent(msg)}` : `https://wa.me/?text=${encodeURIComponent(msg)}`;
                window.open(waUrl, '_blank');
            });

            // Gallery Photo Upload (Matching Flutter GalleryApi.insertGallery)
            document.getElementById('gallery-upload-input')?.addEventListener('change', async (e) => {
                const file = e.target.files[0];
                if (!file) return;

                if (file.size > 10 * 1024 * 1024) {
                    this.showToast('Photo size must be less than 10MB', 'error');
                    return;
                }

                const formData = new FormData();
                formData.append('file', file);

                this.showToast('Uploading photo to Media Gallery...');
                const res = await window.ApiClient.requestMultipart('insert', formData, {
                    table: 'gallery',
                    data: {
                        user_id: String(this.currentUser.sno),
                        date: new Date().toISOString().split('T')[0]
                    }
                });

                if (res && res.status) {
                    this.showToast('Photo uploaded successfully to Media Gallery!');
                    this.loadGallery();
                } else {
                    this.showToast(res ? res.message : 'Could not upload photo', 'error');
                }
            });

            // Logout
            document.querySelectorAll('.btn-logout-action').forEach(btn => {
                btn.addEventListener('click', () => {
                    if (confirm('Are you sure you want to log out of your BLF portal?')) {
                        window.Auth.logout();
                    }
                });
            });
        }
    };

    window.App = App;
})(window);
