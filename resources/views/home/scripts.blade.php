{{-- Dashboard scripts, moved out of home.blade.php. They use Blade data, so they stay inline. --}}
<script>
        document.addEventListener('DOMContentLoaded', () => {
            const setups = [
                ['[data-incident-form]', 'incident_children[]'],
                ['[data-mood-form]', 'mood_children[]'],
                ['[data-milestone-form]', 'data-child-gender[]'],
                ['[data-document-form]', 'document_children[]'],
                ['[data-need-form]', 'need_children[]'],
                ['[data-behavior-form]', 'behavior_children[]'],
                ['[data-observation-form]', 'observation_children[]'],
                ['[data-nursing-form]', 'nursing_children[]'],
                ['[data-pumping-form]', 'pumping_children[]'],
                ['[data-bath-form]', 'bath_children[]'],
            ];

            const syncRequired = (formSelector, inputName) => {
                const form = document.querySelector(formSelector);
                if (!form) return;

                const checkboxes = [...form.querySelectorAll(`input[name="${inputName}"]`)];
                const oneChecked = checkboxes.some(cb => cb.checked);

                checkboxes.forEach((cb, i) => {
                    cb.required = !oneChecked && i === 0;
                });
            };

            setups.forEach(([formSelector, inputName]) => {
                syncRequired(formSelector, inputName);

                document.addEventListener('change', (e) => {
                    if (e.target.matches(`input[name="${inputName}"]`)) {
                        syncRequired(formSelector, inputName);
                    }
                });
            });

            // refreshChildrenForRoom(false);
        });



        document.addEventListener('DOMContentLoaded', () => {
            // Shared helper used across many modals. Must be defined early because several
            // `ensure*Defaults()` functions run immediately during page init.
            const formatTime = (value) => {
                if (!value) {
                    return '6:00 PM';
                }
                const [hour, minute] = value.split(':').map(Number);
                const isPm = hour >= 12;
                const displayHour = hour % 12 || 12;
                return `${displayHour}:${minute.toString().padStart(2, '0')} ${isPm ? 'PM' : 'AM'}`;
            };
            const nurseryTimeZone = @json($nurseryTimezone);
            const nurseryDateTimeFormatter = new Intl.DateTimeFormat('en-CA', {
                timeZone: nurseryTimeZone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            });
            const getNurseryDateTimeParts = (value = new Date()) => {
                const parts = Object.fromEntries(
                    nurseryDateTimeFormatter
                    .formatToParts(value)
                    .filter((part) => part.type !== 'literal')
                    .map((part) => [part.type, part.value])
                );

                return {
                    date: `${parts.year}-${parts.month}-${parts.day}`,
                    time: `${parts.hour}:${parts.minute}`,
                };
            };
            const getNurseryTodayValue = () => getNurseryDateTimeParts().date;
            const getReminderSoundKeyForItem = (item) => {
                const id = item?.getAttribute('data-feed-id') || '';
                const occurrence = item?.getAttribute('data-feed-occurrence') || '';
                return id ? `${getNurseryTodayValue()}:${id}:${occurrence}` : '';
            };
            const formatNurseryTodayLabel = (value) => {
                if (!value) {
                    return 'Today';
                }

                return value === getNurseryTodayValue() ? 'Today' : value;
            };
            const getReminderStopButtons = () => remindersContainer ?
                Array.from(remindersContainer.querySelectorAll('[data-reminder-stop-sound]')) : [];
            const syncReminderStopButtons = () => {
                getReminderStopButtons().forEach((button) => {
                    button.classList.toggle('d-none', !reminderSoundPlaying);
                });
            };
            const ensureReminderAudioElement = () => {
                if (!reminderAudio) {
                    reminderAudio = new Audio(reminderSoundUrl);
                    reminderAudio.preload = 'auto';
                    reminderAudio.loop = true;
                    reminderAudio.playsInline = true;
                }

                return reminderAudio;
            };
            const primeReminderAudio = async () => {
                const audio = ensureReminderAudioElement();
                if (reminderAudioPrimed) {
                    return true;
                }

                audio.muted = true;

                try {
                    await audio.play();
                    audio.pause();
                    audio.currentTime = 0;
                    reminderAudioPrimed = true;
                    return true;
                } catch (error) {
                    return false;
                } finally {
                    audio.muted = false;
                }
            };
            const stopReminderSound = () => {
                if (reminderSoundTimeoutId) {
                    window.clearTimeout(reminderSoundTimeoutId);
                    reminderSoundTimeoutId = null;
                }

                if (reminderAudio) {
                    try {
                        reminderAudio.pause();
                    } catch (error) {
                        // Ignore browser playback errors.
                    }
                    reminderAudio.currentTime = 0;
                }

                reminderSoundPlaying = false;
                syncReminderStopButtons();
            };
            const startReminderSound = async () => {
                if (reminderSoundTimeoutId) {
                    window.clearTimeout(reminderSoundTimeoutId);
                }

                const audio = ensureReminderAudioElement();

                try {
                    audio.pause();
                    audio.currentTime = 0;
                    audio.loop = true;
                    audio.muted = false;
                    await audio.play();
                } catch (error) {
                    reminderSoundPlaying = false;
                    syncReminderStopButtons();
                    return false;
                }

                reminderSoundPlaying = true;
                syncReminderStopButtons();

                reminderSoundTimeoutId = window.setTimeout(() => {
                    stopReminderSound();
                }, 60000);

                return true;
            };
            const syncReminderAlertState = () => {
                const activeReminderKeys = remindersContainer ?
                    Array.from(remindersContainer.querySelectorAll('[data-feed-type="medicine_reminder"][data-feed-id][data-reminder-sound-active="true"]'))
                    .map((item) => getReminderSoundKeyForItem(item))
                    .filter(Boolean) : [];

                if (!activeReminderKeys.length) {
                    stopReminderSound();
                    return;
                }

                const unheardKeys = activeReminderKeys.filter((key) => !heardReminderSoundKeys.has(key));
                // Ring only at the reminder's time. The browser blocks sound until the page is
                // clicked, so a reminder missed then must not ring later on a click or refresh.
                const nowParts = getNurseryDateTimeParts();
                const nowMinutes = Date.parse(`${nowParts.date}T${nowParts.time}:00Z`) / 60000;
                const isRingTime = (key) => {
                    const occurrence = key.split(':').slice(-2).join(':'); // "YYYY-MM-DD HH:MM"
                    const at = Date.parse(`${occurrence.replace(' ', 'T')}:00Z`) / 60000;
                    return Number.isFinite(at) && nowMinutes - at <= reminderRingWindowMinutes;
                };
                const missedKeys = unheardKeys.filter((key) => !isRingTime(key));
                if (missedKeys.length) {
                    rememberHeardReminderSounds(missedKeys);
                }
                const newReminderKeys = unheardKeys.filter((key) => isRingTime(key));

                if (newReminderKeys.length) {
                    void startReminderSound().then((started) => {
                        if (!started) {
                            return;
                        }

                        rememberHeardReminderSounds(newReminderKeys);
                    });
                    return;
                }

                syncReminderStopButtons();
            };
            ['pointerdown', 'keydown', 'touchstart'].forEach((eventName) => {
                document.addEventListener(eventName, () => {
                    void primeReminderAudio().then((primed) => {
                        if (primed && remindersContainer) {
                            syncReminderAlertState();
                        }
                    });
                }, {
                    passive: true,
                    once: true,
                });
            });
            const resolvePickerButtonSelector = (input) => {
                const datasetKey = Object.keys(input.dataset || {}).find((key) => key.endsWith('Input'));
                if (!datasetKey) {
                    return null;
                }

                const buttonKey = datasetKey.slice(0, -'Input'.length).replace(/([A-Z])/g, '-$1')
                    .toLowerCase();

                return `[data-${buttonKey}]`;
            };
            const syncEmptyDateTimePickers = (root = document) => {
                const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
                const nowParts = getNurseryDateTimeParts();

                scope.querySelectorAll('input[type="date"], input[type="time"]').forEach((input) => {
                    const buttonSelector = resolvePickerButtonSelector(input);
                    const button = buttonSelector ? (scope.querySelector(buttonSelector) || document
                        .querySelector(
                            buttonSelector)) : null;

                    if (input.dataset.skipAutoFill === 'true') {
                        return;
                    }

                    if (input.type === 'date' && !input.value) {
                        input.value = nowParts.date;
                    }

                    if (input.type === 'time' && !input.value) {
                        input.value = nowParts.time;
                    }

                    if (!button) {
                        return;
                    }

                    if (input.type === 'date') {
                        button.textContent = formatNurseryTodayLabel(input.value);
                    } else if (input.type === 'time') {
                        button.textContent = formatTime(input.value);
                    }
                });
            };

            const trigger = document.querySelector('[data-message-trigger]');
            const roomSelect = document.getElementById('roomSelect');
            const clearLogsTriggers = Array.from(document.querySelectorAll('[data-clear-logs-trigger]'));
            const clearLogsModalElement = document.getElementById('clearLogsModal');
            const clearLogsConfirmButton = clearLogsModalElement?.querySelector('[data-clear-logs-confirm]');
            const clearLogsModalTitle = clearLogsModalElement?.querySelector('[data-clear-logs-modal-title]');
            const clearLogsScopeLabel = clearLogsModalElement?.querySelector('[data-clear-logs-scope]');
            const clearLogsDescription = clearLogsModalElement?.querySelector('[data-clear-logs-description]');
            const clearLogsStatus = document.querySelector('[data-clear-logs-status]');
            const messageRoomInput = document.querySelector('input[name="room_id"]');
            const bottleRoomInput = document.querySelector('[data-bottle-form] input[name="room_id"]');
            const modalElement = document.getElementById('messageModal');
            const bottleModalElement = document.getElementById('bottleModal');
            const diaperModalElement = document.getElementById('diaperModal');
            const sleepModalElement = document.getElementById('sleepModal');
            const activityModalElement = document.getElementById('activityModal');
            const signInModalElement = document.getElementById('signInModal');
            const signOutModalElement = document.getElementById('signOutModal');
            const photoModalElement = document.getElementById('photoModal');
            const diaryModalElement = document.getElementById('diaryModal');
            const solidModalElement = document.getElementById('solidModal');
            const pottyModalElement = document.getElementById('pottyModal');
            const cupModalElement = document.getElementById('cupModal');
            const healthModalElement = document.getElementById('healthModal');
            const tempModalElement = document.getElementById('tempModal');
            const medicineModalElement = document.getElementById('medicineModal');
            const medicineReminderModalElement = document.getElementById('medicineReminderModal');
            const vaccineModalElement = document.getElementById('vaccineModal');
            const doctorVisitModalElement = document.getElementById('doctorVisitModal');
            const heightModalElement = document.getElementById('heightModal');
            const weightModalElement = document.getElementById('weightModal');
            const headSizeModalElement = document.getElementById('headSizeModal');
            const teethingModalElement = document.getElementById('teethingModal');
            const feedContainer = document.querySelector('[data-home-feed]');
            const remindersContainer = document.querySelector('[data-home-reminders]');
            const alertViewAllLink = document.querySelector('[data-alert-view-all]');
            const scheduleContainer = document.querySelector('[data-home-schedule]');
            const scheduleDateLabel = document.querySelector('[data-home-schedule-date]');
            const reminderSoundUrl = @json(asset('/public/alarm.mp3'));
            // Reminders that already rang on this device. Kept in browser storage so a refresh,
            // or the first click after it, does not ring the same reminder again.
            const heardReminderStorageKey = 'nf-heard-reminder-sounds';
            // The alarm may start up to this many minutes after the reminder time (the dashboard
            // refreshes every 10 s, but pauses while a form is open).
            const reminderRingWindowMinutes = 2;
            const heardReminderSoundKeys = (() => {
                try {
                    const saved = JSON.parse(window.localStorage.getItem(heardReminderStorageKey) || '[]');
                    return new Set(Array.isArray(saved) ? saved.map(String) : []);
                } catch (error) {
                    return new Set();
                }
            })();
            const rememberHeardReminderSounds = (keys) => {
                keys.forEach((key) => heardReminderSoundKeys.add(key));
                try {
                    // Keys start with the nursery date; keep only the last two days.
                    const cutoff = new Date(Date.now() - 2 * 86400000).toISOString().slice(0, 10);
                    const kept = Array.from(heardReminderSoundKeys).filter((key) => key.slice(0, 10) >= cutoff);
                    window.localStorage.setItem(heardReminderStorageKey, JSON.stringify(kept.slice(-200)));
                } catch (error) {
                    // Storage blocked (private mode): the in-page list still applies.
                }
            };
            let reminderAudio = null;
            let reminderAudioPrimed = false;
            let reminderSoundTimeoutId = null;
            let reminderSoundPlaying = false;
            const childrenOverviewCard = document.querySelector('.nf-overview-card');
            const childrenGrid = childrenOverviewCard?.querySelector('.nf-children-grid');
            const childrenSearchInput = childrenOverviewCard?.querySelector('[data-children-search]');
            const childrenSearchEmpty = childrenOverviewCard?.querySelector('[data-child-search-empty]');
            const childrenFilterButtons = Array.from(childrenOverviewCard?.querySelectorAll('[data-children-filter]') || []);
            const childrenViewToggle = childrenOverviewCard?.querySelector('[data-children-view-toggle]');
            const childrenPrevButton = childrenOverviewCard?.querySelector('.nf-children-prev');
            const childrenNextButton = childrenOverviewCard?.querySelector('.nf-children-next');
            const childrenDots = childrenOverviewCard?.querySelector('.nf-children-dots');
            let activeChildrenPage = 0;
            let childrenSwipeStartX = null;
            let childrenSwipeStartY = null;
            let childrenListView = false;
            let activeChildrenFilter = 'all';
            const childrenEndpoint = @json(route('home.children'));
            const messageForm = document.querySelector('[data-message-form]');
            const bottleForm = document.querySelector('[data-bottle-form]');
            const diaperForm = document.querySelector('[data-diaper-form]');
            const messageMethodInput = document.querySelector('[data-message-method]');
            const bottleMethodInput = document.querySelector('[data-bottle-method]');

            const getChildrenCardsPerPage = () => {
                if (window.matchMedia('(max-width: 575.98px)').matches) {
                    return 2;
                }

                if (window.matchMedia('(max-width: 767.98px)').matches) {
                    return 4;
                }

                if (window.matchMedia('(max-width: 1199.98px)').matches) {
                    return 6;
                }

                if (window.matchMedia('(max-width: 1500px)').matches) {
                    return 8;
                }

                return 10;
            };

            const getChildrenSearchTerm = () => (childrenSearchInput?.value || '').trim().toLowerCase();

            const syncChildrenCarousel = () => {
                if (!childrenGrid) {
                    return;
                }

                const allCards = Array.from(childrenGrid.querySelectorAll('.nf-child-card'));
                const cards = allCards.filter((card) =>
                    !card.classList.contains('is-room-hidden') &&
                    !card.classList.contains('is-search-hidden') &&
                    !card.classList.contains('is-filter-hidden')
                );
                const isSearching = getChildrenSearchTerm().length > 0;
                const isFiltering = activeChildrenFilter !== 'all';

                if (childrenSearchEmpty) {
                    childrenSearchEmpty.classList.toggle('is-hidden', (!isSearching && !isFiltering) || !allCards.length || cards.length > 0);
                }

                cards.forEach((card) => card.classList.remove('is-hidden'));
                if (childrenPrevButton) {
                    childrenPrevButton.hidden = true;
                }

                if (childrenNextButton) {
                    childrenNextButton.hidden = true;
                }

                if (childrenDots) {
                    childrenDots.hidden = true;
                }

                activeChildrenPage = 0;
            };

            const applyChildrenSearch = () => {
                if (!childrenGrid) {
                    return;
                }

                const term = getChildrenSearchTerm();
                Array.from(childrenGrid.querySelectorAll('.nf-child-card')).forEach((card) => {
                    const searchableText = (card.dataset.childSearch || card.textContent || '').toLowerCase();
                    card.classList.toggle('is-search-hidden', term.length > 0 && !searchableText.includes(term));
                    card.classList.toggle(
                        'is-filter-hidden',
                        activeChildrenFilter !== 'all' && card.dataset.childStatus !== activeChildrenFilter
                    );
                });

                activeChildrenPage = 0;
                syncChildrenCarousel();
            };

            childrenFilterButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    activeChildrenFilter = button.dataset.childrenFilter || 'all';
                    childrenFilterButtons.forEach((item) => {
                        const isActive = item === button;
                        item.classList.toggle('is-active', isActive);
                        item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                    });
                    applyChildrenSearch();
                });
            });

            childrenViewToggle?.addEventListener('click', () => {
                childrenListView = !childrenListView;
                childrenOverviewCard?.classList.toggle('is-list-view', childrenListView);
                childrenViewToggle.classList.toggle('is-active', childrenListView);
                childrenViewToggle.setAttribute('aria-pressed', childrenListView ? 'true' : 'false');
                childrenViewToggle.setAttribute(
                    'aria-label',
                    childrenListView ? 'Switch to grid view' : 'Switch to list view'
                );
                const icon = childrenViewToggle.querySelector('i');
                if (icon) {
                    icon.className = childrenListView ? 'fa-solid fa-border-all' : 'fa-solid fa-list-ul';
                }
                activeChildrenPage = 0;
                syncChildrenCarousel();
            });

            const moveChildrenCarousel = (direction) => {
                if (!childrenGrid || childrenListView) {
                    return;
                }

                const totalCards = childrenGrid.querySelectorAll('.nf-child-card:not(.is-room-hidden):not(.is-search-hidden):not(.is-filter-hidden)').length;
                const pageCount = Math.ceil(totalCards / getChildrenCardsPerPage());
                if (pageCount <= 1) {
                    return;
                }

                activeChildrenPage = (activeChildrenPage + direction + pageCount) % pageCount;
                syncChildrenCarousel();
            };

            childrenPrevButton?.addEventListener('click', () => {
                moveChildrenCarousel(-1);
            });

            childrenNextButton?.addEventListener('click', () => {
                moveChildrenCarousel(1);
            });

            childrenDots?.addEventListener('click', (event) => {
                const dot = event.target.closest('[data-children-page]');
                if (!dot) {
                    return;
                }

                activeChildrenPage = Number(dot.dataset.childrenPage || 0);
                syncChildrenCarousel();
            });

            childrenSearchInput?.addEventListener('input', applyChildrenSearch);
            childrenSearchInput?.addEventListener('search', applyChildrenSearch);

            childrenGrid?.addEventListener('touchstart', (event) => {
                const touch = event.touches?.[0];
                if (!touch) {
                    return;
                }

                childrenSwipeStartX = touch.clientX;
                childrenSwipeStartY = touch.clientY;
            }, {
                passive: true
            });

            childrenGrid?.addEventListener('touchend', (event) => {
                const touch = event.changedTouches?.[0];
                if (!touch || childrenSwipeStartX === null || childrenSwipeStartY === null) {
                    return;
                }

                const deltaX = touch.clientX - childrenSwipeStartX;
                const deltaY = touch.clientY - childrenSwipeStartY;

                childrenSwipeStartX = null;
                childrenSwipeStartY = null;

                if (Math.abs(deltaX) < 45 || Math.abs(deltaX) < Math.abs(deltaY)) {
                    return;
                }

                moveChildrenCarousel(deltaX < 0 ? 1 : -1);
            }, {
                passive: true
            });

            window.addEventListener('resize', syncChildrenCarousel);
            applyChildrenSearch();
           
// document.querySelectorAll('.modal').forEach((modalNode) => {
//     modalNode.addEventListener('show.bs.modal', () => {
//         syncEmptyDateTimePickers(modalNode);
//         const form = modalNode.querySelector('form');
//         if (form) {
//             const submitBtn = form.querySelector('button[type="submit"]');
//             if (submitBtn) {
//                 submitBtn.disabled = false;
//             }
//         }
//     });
    
//     modalNode.addEventListener('hidden.bs.modal', (event) => {
//         // CRITICAL FIX: For sign modals, do NOT refresh children
//         const modalId = modalNode.id;
//         if (modalId === 'signInModal' || modalId === 'signOutModal') {
//             // Just reset the form without triggering any global refresh
//             const form = modalNode.querySelector('form');
//             if (form) {
//                 form.reset();
//                 const submitBtn = form.querySelector('button[type="submit"]');
//                 if (submitBtn) {
//                     submitBtn.disabled = false;
//                     submitBtn.textContent = modalId === 'signInModal' ? 'Sign In' : 'Sign Out';
//                 }
//             }
//             return; // Don't proceed further
//         }
        
//         // For other modals, reset form
//         const form = modalNode.querySelector('form');
//         if (form) {
//             form.reset();
//             const submitBtn = form.querySelector('button[type="submit"]');
//             if (submitBtn) {
//                 submitBtn.disabled = false;
//             }
//         }
//         syncEmptyDateTimePickers(modalNode);
//     });
    
//     syncEmptyDateTimePickers(modalNode);
// });

const clearScopedChildActionContext = (modalNode, form = null) => {
    if (modalNode) {
        delete modalNode.dataset.scopedChildId;
        delete modalNode.dataset.scopedChildAction;
    }
    if (form) {
        delete form.dataset.scopedChildId;
        delete form.dataset.scopedChildAction;
        form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((input) => {
            if (/(?:^children|\w+_children)\[\]$/.test(input.name || '')) {
                input.checked = false;
                input.defaultChecked = false;
                input.removeAttribute('checked');
            }
        });
    }
};

// FIXED: Modal event handlers with proper sign modal handling
document.querySelectorAll('.modal').forEach((modalNode) => {
    modalNode.addEventListener('show.bs.modal', () => {
        syncEmptyDateTimePickers(modalNode);
        const form = modalNode.querySelector('form');
        if (form) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = false;
            }
        }
    });
    
    modalNode.addEventListener('hidden.bs.modal', async (event) => {
        // CRITICAL FIX: For sign modals, refresh children and feed
        const modalId = modalNode.id;
        if (modalId === 'signInModal' || modalId === 'signOutModal') {
            // Reset form
            const form = modalNode.querySelector('form');
            clearScopedChildActionContext(modalNode, form);
            if (form) {
                form.reset();
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = modalId === 'signInModal' ? 'Sign In' : 'Sign Out';
                }
            }
            // Refresh everything after modal closes
            await refreshChildrenForRoom(false);
            await refreshFeed(1);
            return;
        }
        
        // For other modals, reset form
        const form = modalNode.querySelector('form');
        clearScopedChildActionContext(modalNode, form);
        if (form) {
            form.reset();
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = false;
            }
        }
        syncEmptyDateTimePickers(modalNode);
    });
    
    syncEmptyDateTimePickers(modalNode);
});
            const childContainerConfigs = new Map();
            const childContainerDefinitions = [{
                    formSelector: '[data-message-form]',
                    inputName: 'message_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-bottle-form]',
                    inputName: 'bottle_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-diaper-form]',
                    inputName: 'diaper_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-sleep-form]',
                    inputName: 'sleep_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-activity-form]',
                    inputName: 'activity_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-sign-form]',
                    inputName: 'sign_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-photo-form]',
                    inputName: 'photo_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-diary-form]',
                    inputName: 'diary_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-solid-form]',
                    inputName: 'solid_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    includeGender: true
                },
                {
                    formSelector: '[data-potty-form]',
                    inputName: 'potty_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-cup-form]',
                    inputName: 'cup_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox'
                },
                {
                    formSelector: '[data-health-form]',
                    inputName: 'health_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-temperature-form]',
                    inputName: 'temperature_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-medicine-form]',
                    inputName: 'medicine_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-vaccine-form]',
                    inputName: 'vaccine_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-doctor-visit-form]',
                    inputName: 'doctor_visit_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-height-form]',
                    inputName: 'height_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-weight-form]',
                    inputName: 'weight_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-head-size-form]',
                    inputName: 'head_size_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-teething-form]',
                    inputName: 'teething_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-mood-form]',
                    inputName: 'mood_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-milestone-form]',
                    inputName: 'milestone_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true,
                    includeGender: true
                },
                {
                    formSelector: '[data-document-form]',
                    inputName: 'document_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-incident-form]',
                    inputName: 'incident_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-need-form]',
                    inputName: 'need_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-behavior-form]',
                    inputName: 'behavior_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-lesson-form]',
                    inputName: 'lesson_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-observation-form]',
                    inputName: 'observation_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-nursing-form]',
                    inputName: 'nursing_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-pumping-form]',
                    inputName: 'pumping_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
                {
                    formSelector: '[data-bath-form]',
                    inputName: 'bath_children[]',
                    defaultSelectionMode: 'none',
                    inputType: 'checkbox',
                    required: true
                },
            ];

            const escapeHtml = (value) => String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');

            const childRoomIdsById = new Map(
                Object.entries(@json(($allChildren ?? collect())->pluck('room_id', 'id')->all()))
                .map(([childId, roomId]) => [String(childId), roomId === null ? '' : String(roomId)])
            );
            const NativeFormData = window.FormData;
            const trackedFormDataSources = new WeakMap();
            const nativeFetch = typeof window.fetch === 'function' ? window.fetch.bind(window) : null;

            const rememberChildRoomIds = (children = []) => {
                if (!Array.isArray(children)) {
                    return;
                }

                children.forEach((child) => {
                    const childId = String(child?.id ?? '').trim();
                    if (!childId) {
                        return;
                    }

                    const roomId = child?.room_id;
                    childRoomIdsById.set(childId, roomId === null || typeof roomId === 'undefined' ? '' :
                        String(roomId));
                });
            };

            const isChildSelectionInput = (input) => input instanceof HTMLInputElement &&
                ['checkbox', 'radio'].includes(input.type) &&
                String(input.name || '').endsWith('_children[]');

            const resolveChildRoomId = (inputOrChildId) => {
                const childId = inputOrChildId instanceof HTMLInputElement ?
                    String(inputOrChildId.value ?? '').trim() :
                    String(inputOrChildId ?? '').trim();

                if (!childId) {
                    return '';
                }

                if (inputOrChildId instanceof HTMLInputElement) {
                    const inlineRoomId = String(inputOrChildId.dataset.childRoomId || '').trim();
                    if (inlineRoomId) {
                        childRoomIdsById.set(childId, inlineRoomId);
                        return inlineRoomId;
                    }
                }

                return String(childRoomIdsById.get(childId) || '').trim();
            };

            const annotateChildRoomInputs = (root = document) => {
                if (!root || typeof root.querySelectorAll !== 'function') {
                    return;
                }

                root.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((input) => {
                    if (!isChildSelectionInput(input)) {
                        return;
                    }

                    const roomId = resolveChildRoomId(input);
                    if (roomId) {
                        input.dataset.childRoomId = roomId;
                    } else {
                        delete input.dataset.childRoomId;
                    }
                });
            };

            const resolveSelectedChildInputs = (form) => Array.from(form?.querySelectorAll('input:checked') || [])
                .filter((input) => isChildSelectionInput(input));

            const resolveFormOverrideMethod = (formData, init) => String(
                formData?.get('_method') || init?.method || 'POST'
            ).toUpperCase();

            const resolveSignLabelForForm = (form) => {
                const signValue = form?.querySelector('input[name="sign_type"]')?.value ||
                    form?.dataset?.signKind || 'sign_in';

                return signValue === 'sign_out' ? 'Sign Out' : 'Sign In';
            };

            const resolveSignNoteValue = (form, childInputs = null) => {
                const selectedChildren = Array.isArray(childInputs) ? childInputs : Array.from(form?.querySelectorAll(
                    'input[name="sign_children[]"]:checked') || []);
                const signLabel = resolveSignLabelForForm(form);

                if (!selectedChildren.length) {
                    return `No child selected: ${signLabel}`;
                }

                if (selectedChildren.length === 1) {
                    const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                            '.message-child-name')
                        ?.textContent?.trim() || 'Child';

                    return `${nameValue}: ${signLabel}`;
                }

                const names = selectedChildren.map((child) =>
                    child.closest('.message-child')?.querySelector('.message-child-name')
                    ?.textContent?.trim() || 'Child'
                ).join(', ');
                const displayNames = names.length > 50 ? `${names.substring(0, 47)}...` : names;

                return `${displayNames}: ${signLabel}`;
            };

            const applyRoomScopedFormOverrides = (form, sourceFormData, scopedFormData, childInputs) => {
                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                if (!form.matches('[data-sign-form]')) {
                    return;
                }

                const currentNoteValue = String(sourceFormData?.get('sign_note') || '').trim();
                const currentAutoNote = resolveSignNoteValue(form).trim();

                if (!currentNoteValue || currentNoteValue === currentAutoNote) {
                    scopedFormData.set('sign_note', resolveSignNoteValue(form, childInputs));
                }
            };

            const buildRoomScopedFormData = (sourceFormData, roomId, childInputs) => {
                const scopedFormData = new NativeFormData();
                const childInputNames = new Set(childInputs.map((input) => input.name));

                for (const [key, value] of sourceFormData.entries()) {
                    if (key === 'room_id' || childInputNames.has(key)) {
                        continue;
                    }

                    scopedFormData.append(key, value);
                }

                if (roomId) {
                    scopedFormData.set('room_id', roomId);
                }

                childInputs.forEach((input) => {
                    scopedFormData.append(input.name, input.value);
                });

                const sourceForm = trackedFormDataSources.get(sourceFormData);
                applyRoomScopedFormOverrides(sourceForm, sourceFormData, scopedFormData, childInputs);

                return scopedFormData;
            };

            const submitRoomAwareDashboardForm = async (input, init, form, formData) => {
                const selectedChildInputs = resolveSelectedChildInputs(form);
                if (!selectedChildInputs.length) {
                    return nativeFetch(input, init);
                }

                const roomGroups = new Map();
                for (const childInput of selectedChildInputs) {
                    const roomId = resolveChildRoomId(childInput);
                    if (!roomId) {
                        return nativeFetch(input, init);
                    }

                    if (!roomGroups.has(roomId)) {
                        roomGroups.set(roomId, []);
                    }

                    roomGroups.get(roomId).push(childInput);
                }

                const effectiveMethod = resolveFormOverrideMethod(formData, init);
                if (effectiveMethod !== 'POST' && roomGroups.size !== 1) {
                    return nativeFetch(input, init);
                }

                let lastResponse = null;
                for (const [roomId, childInputs] of roomGroups.entries()) {
                    lastResponse = await nativeFetch(input, {
                        ...init,
                        body: buildRoomScopedFormData(formData, roomId, childInputs),
                    });

                    if (!lastResponse.ok) {
                        return lastResponse;
                    }
                }

                return lastResponse || nativeFetch(input, init);
            };

            if (typeof NativeFormData === 'function') {
                const TrackedFormData = function(...args) {
                    const formData = new NativeFormData(...args);
                    const [sourceForm] = args;

                    if (sourceForm instanceof HTMLFormElement) {
                        trackedFormDataSources.set(formData, sourceForm);
                    }

                    return formData;
                };

                TrackedFormData.prototype = NativeFormData.prototype;
                Object.setPrototypeOf(TrackedFormData, NativeFormData);
                window.FormData = TrackedFormData;
            }

            if (nativeFetch) {
                window.fetch = async (input, init = {}) => {
                    const formData = init?.body;
                    const sourceForm = formData instanceof NativeFormData ?
                        trackedFormDataSources.get(formData) :
                        null;

                    if (
                        !(sourceForm instanceof HTMLFormElement) ||
                        !sourceForm.querySelector('input[name="room_id"]') ||
                        (roomSelect?.value || '').trim() !== ''
                    ) {
                        return nativeFetch(input, init);
                    }

                    return submitRoomAwareDashboardForm(input, init, sourceForm, formData);
                };
            }

            annotateChildRoomInputs();

            const resolveChildSelectionMode = (inputs) => {
                if (!inputs.length) {
                    return 'none';
                }

                const checkedInputs = inputs.filter((input) => input.checked);
                if (checkedInputs.length === inputs.length) {
                    return 'all';
                }

                if (checkedInputs.length === 1 && checkedInputs[0] === inputs[0]) {
                    return 'first';
                }

                if (checkedInputs.length === 0) {
                    return 'none';
                }

                return 'preserve';
            };

            const resolveChildContainerConfig = (container) => {
                const cachedConfig = childContainerConfigs.get(container);
                if (cachedConfig) {
                    return cachedConfig;
                }

                const form = container.closest('form');
                const definition = form ?
                    childContainerDefinitions.find((item) => form.matches(item.formSelector)) :
                    null;
                const inputs = Array.from(container.querySelectorAll(
                    'input[type="checkbox"], input[type="radio"]'));
                const firstInput = inputs[0];

                if (!definition && !firstInput) {
                    return null;
                }

                const config = {
                    inputName: definition?.inputName || firstInput?.name || '',
                    defaultSelectionMode: definition?.defaultSelectionMode || resolveChildSelectionMode(
                        inputs),
                    inputType: definition?.inputType || firstInput?.type || 'checkbox',
                    required: definition?.required ?? inputs.some((input) => input.required),
                    includeGender: definition?.includeGender ?? inputs.some((input) => input.hasAttribute(
                        'data-child-gender')),
                };

                if (!config.inputName) {
                    return null;
                }

                childContainerConfigs.set(container, config);

                return config;
            };

            const registerMessageChildContainers = () => {
                document.querySelectorAll('.message-children').forEach((container) => {
                    resolveChildContainerConfig(container);
                });
            };

            const buildMessageChildMarkup = (child, config, checked) => {
                const childName = child?.name || 'Child';
                const childId = String(child?.id ?? '');
                const childInitial = window.nfInitials ? window.nfInitials(childName) : (childName.trim().charAt(0) || 'C').toUpperCase();
                const photoMarkup = child?.photo_url ?
                    `<img src="${escapeHtml(child.photo_url)}" alt="${escapeHtml(childName)}">` :
                    escapeHtml(childInitial);
                const inputType = config.inputType === 'radio' ? 'radio' : 'checkbox';
                const checkedAttr = checked ? ' checked' : '';
                const requiredAttr = config.required ? ' required' : '';
                const genderAttr = config.includeGender ?
                    ` data-child-gender="${escapeHtml(child?.gender || '')}"` : '';
                const roomIdAttr = child?.room_id ?
                    ` data-child-room-id="${escapeHtml(child.room_id)}"` : '';
                const activeSleepIdAttr = child?.active_sleep_id ?
                    ` data-sleep-active-id="${escapeHtml(child.active_sleep_id)}"` : '';
                const activeSleepStartDateAttr = child?.active_sleep_start_date ?
                    ` data-sleep-active-start-date="${escapeHtml(child.active_sleep_start_date)}"` : '';
                const activeSleepStartTimeAttr = child?.active_sleep_start_time ?
                    ` data-sleep-active-start-time="${escapeHtml(child.active_sleep_start_time)}"` : '';
                const activeSleepNoteAttr = child?.active_sleep_note ?
                    ` data-sleep-active-note="${escapeHtml(child.active_sleep_note)}"` : '';

                return `<label class="message-child">
                            <input type="${escapeHtml(inputType)}" name="${escapeHtml(config.inputName)}" value="${escapeHtml(childId)}" data-child-name="${escapeHtml(childName)}"${checkedAttr}${requiredAttr}${genderAttr}${roomIdAttr}${activeSleepIdAttr}${activeSleepStartDateAttr}${activeSleepStartTimeAttr}${activeSleepNoteAttr}>
                            <span class="message-child-avatar">
                                ${photoMarkup}
                            </span>
                            <span class="message-child-name">${escapeHtml(childName)}</span>
                        </label>`;
            };

// ======================  

const renderMessageChildContainer = (container, children) => {
    const config = resolveChildContainerConfig(container);
    if (!config) {
        return;
    }

    const form = container.closest('form');
    const scopedChildId = String(form?.dataset?.scopedChildId || '').trim();
    const isSignInModal = form && form.closest('[data-sign-kind="sign_in"]') !== null;
    const isSignOutModal = form && form.closest('[data-sign-kind="sign_out"]') !== null;
    const isSignModal = isSignInModal || isSignOutModal;
    
    // For activity modals
    const isActivityModal = !isSignModal && form && (
        form.closest('[data-bottle-form]') !== null ||
        form.closest('[data-diaper-form]') !== null ||
        form.closest('[data-sleep-form]') !== null ||
        form.closest('[data-activity-form]') !== null ||
        form.closest('[data-message-form]') !== null  ||
         form.closest('[data-solid-form]') !== null ||
        form.closest('[data-potty-form]') !== null ||
        form.closest('[data-cup-form]') !== null ||
        form.closest('[data-photo-form]') !== null ||
        form.closest('[data-diary-form]') !== null ||
        form.closest('[data-health-form]') !== null ||
        form.closest('[data-temperature-form]') !== null ||
        form.closest('[data-medicine-form]') !== null ||
        form.closest('[data-medicine-reminder-form]') !== null ||
        form.closest('[data-vaccine-form]') !== null ||
        form.closest('[data-doctor-visit-form]') !== null ||
        form.closest('[data-height-form]') !== null ||
        form.closest('[data-weight-form]') !== null ||
        form.closest('[data-head-size-form]') !== null ||
        form.closest('[data-teething-form]') !== null ||
        form.closest('[data-mood-form]') !== null ||
        form.closest('[data-milestone-form]') !== null ||
        form.closest('[data-document-form]') !== null ||
        form.closest('[data-incident-form]') !== null ||
        form.closest('[data-need-form]') !== null ||
        form.closest('[data-behavior-form]') !== null ||
        form.closest('[data-lesson-form]') !== null ||
        form.closest('[data-observation-form]') !== null ||
        form.closest('[data-nursing-form]') !== null ||
        form.closest('[data-pumping-form]') !== null ||
        form.closest('[data-bath-form]') !== null
        
    );
    
    if (!children || !Array.isArray(children) || children.length === 0) {
        container.innerHTML = '<div class="text-muted small">No children available.</div>';
        return;
    }
    
    let filteredChildren = [...children];
    
    // For Sign IN Modal: ONLY show children who are NOT signed in
    if (isSignInModal) {
        filteredChildren = children.filter(child => child.is_signed_in === false);
        if (filteredChildren.length === 0) {
            container.innerHTML = '<div class="text-muted small text-success">✅ All children are already signed in.</div>';
            return;
        }
    }
    // For Sign OUT Modal: ONLY show children who ARE signed in
    else if (isSignOutModal) {
        filteredChildren = children.filter(child => child.is_signed_in === true);
        if (filteredChildren.length === 0) {
            container.innerHTML = '<div class="text-muted small text-warning">⚠️ No children are currently signed in.</div>';
            return;
        }
    }
    // For Activity Modals: ONLY show signed-in children
    else if (isActivityModal) {
        filteredChildren = children.filter(child => child.is_signed_in === true);
        if (filteredChildren.length === 0) {
            container.innerHTML = '<div class="text-muted small text-warning">⚠️ No children are currently signed in. Please sign in a child first.</div>';
            return;
        }
    }

    if (scopedChildId) {
        filteredChildren = filteredChildren.filter((child) => String(child?.id ?? '') === scopedChildId);
        if (filteredChildren.length === 0) {
            container.innerHTML = '<div class="text-muted small text-warning">Selected child is not available for this action.</div>';
            return;
        }
    }
    
    // Preserve any previously selected children that are still in filtered list
    const selectedIds = Array.from(container.querySelectorAll(
            `input[name="${config.inputName}"]:checked`))
        .map((input) => String(input.value));
    const availableIds = new Set(filteredChildren.map((child) => String(child.id)));
    const preservedSelectedIds = selectedIds.filter((id) => availableIds.has(id));
    
    let checkedIds = scopedChildId && availableIds.has(scopedChildId) ?
        new Set([scopedChildId]) :
        new Set(preservedSelectedIds);
    
    container.innerHTML = filteredChildren
        .map((child) => buildMessageChildMarkup(child, config, checkedIds.has(String(child.id))))
        .join('');

    annotateChildRoomInputs(container);
};

const refreshChildrenOverviewCards = (children = []) => {
    if (!childrenGrid || !Array.isArray(children)) {
        return;
    }

    const childrenById = new Map(children
        .map((child) => [String(child?.id ?? '').trim(), child])
        .filter(([childId]) => childId.length > 0));
    let presentCount = 0;
    let sleepingCount = 0;

    children.forEach((child) => {
        if (child?.is_signed_in === true || child?.is_in === true) {
            presentCount += 1;
        }
        if (child?.is_sleeping === true) {
            sleepingCount += 1;
        }
    });

    const totalCount = children.length;
    const absentCount = Math.max(totalCount - presentCount, 0);
    const statusToneClasses = ['is-present', 'is-absent', 'is-sleeping', 'is-meal', 'is-medication'];
    const setToneClass = (element, tone) => {
        if (!element) {
            return;
        }

        statusToneClasses.forEach((className) => element.classList.remove(className));
        element.classList.add(`is-${tone}`);
    };

    childrenGrid.querySelectorAll('.nf-child-card[data-child-id]').forEach((card) => {
        const child = childrenById.get(String(card.dataset.childId || '').trim());
        card.classList.toggle('is-room-hidden', !child);
        if (!child) {
            return;
        }

        const isPresent = child.is_signed_in === true || child.is_in === true;
        const isSleeping = child.is_sleeping === true;
        const alertTone = (card.dataset.childAlertTone || '').trim();
        const alertLabel = (card.dataset.childAlertLabel || '').trim();
        const statusTone = isSleeping ? 'sleeping' : (alertTone || (isPresent ? 'present' : 'absent'));
        const statusLabel = isSleeping ? 'Sleeping' : (alertLabel || (isPresent ? 'Present' : 'Absent'));
        card.dataset.childStatus = isPresent ? 'present' : 'absent';

        const dot = card.querySelector('.nf-status-dot');
        setToneClass(dot, statusTone);

        const statusBadge = card.querySelector('[data-child-status-label]');
        if (statusBadge) {
            statusBadge.textContent = statusLabel;
            setToneClass(statusBadge, statusTone);
        }

        const statusPill = card.querySelector('.nf-child-actions .nf-mini-pill:first-child');
        if (statusPill) {
            const statusIcon = statusPill.querySelector('i');
            if (statusIcon) {
                statusIcon.classList.toggle('fa-circle-check', isPresent);
                statusIcon.classList.toggle('fa-circle', !isPresent);
            }
            const statusText = Array.from(statusPill.childNodes).find((node) => node.nodeType === Node.TEXT_NODE);
            if (statusText) {
                statusText.textContent = isPresent ? ' Present' : ' Away';
            }
        }
    });

    const title = childrenOverviewCard?.querySelector('[data-children-room-title]');
    if (title) {
        title.textContent = `Children Today (${totalCount})`;
    }

    document.querySelectorAll('[data-top-children-count]').forEach((node) => {
        node.textContent = String(totalCount);
    });

    childrenFilterButtons.forEach((button) => {
        const filter = button.dataset.childrenFilter || '';
        if (filter === 'all') {
            button.textContent = `All ${totalCount}`;
        } else if (filter === 'present') {
            button.textContent = `Present ${presentCount}`;
        } else if (filter === 'absent') {
            button.textContent = `Absent ${absentCount}`;
        }
    });

    const presentStat = document.querySelector('[data-dashboard-present-count]');
    if (presentStat) {
        presentStat.textContent = String(presentCount);
    }

    document.querySelectorAll('[data-dashboard-absent-count]').forEach((node) => {
        node.textContent = String(Math.max(totalCount - presentCount, 0));
    });

    const presentLabel = document.querySelector('[data-dashboard-present-label]');
    if (presentLabel) {
        presentLabel.textContent = `Children present of ${totalCount}`;
    }

    const signedInMeta = document.querySelector('[data-dashboard-signed-in-meta]');
    if (signedInMeta) {
        // Same rule as App\Support\TodayCompliance: no sign-ins yet means nothing recorded.
        const registerTone = presentCount === 0 ? 'neutral' : (absentCount > 0 ? 'warning' : 'complete');
        signedInMeta.textContent = presentCount === 0 ? 'Nothing recorded today' : (absentCount > 0 ? `${absentCount} Away` : 'Complete');
        signedInMeta.classList.remove('is-complete', 'is-warning', 'is-danger', 'is-neutral');
        signedInMeta.classList.add(`is-${registerTone}`);
    }

    const sleepingStat = document.querySelector('[data-dashboard-sleeping-count]');
    if (sleepingStat) {
        sleepingStat.textContent = String(sleepingCount);
    }

    // Keep an already-open child panel synchronized with the live card status.
    if (typeof populateChildPanel === 'function' && activeChildCard &&
        childPanel?.classList.contains('is-open')) {
        populateChildPanel(activeChildCard);
    }
};
           

// const renderMessageChildContainer = (container, children) => {
//     const config = resolveChildContainerConfig(container);
//     if (!config) {
//         return;
//     }

//     // IMPORTANT: Check ALL possible modal types
//     const form = container.closest('form');
//     const isSignInModal = form && form.closest('[data-sign-kind="sign_in"]') !== null;
//     const isSignOutModal = form && form.closest('[data-sign-kind="sign_out"]') !== null;
//     const isSignModal = isSignInModal || isSignOutModal;
    
//     // Activity modals - check ALL activity types including sleep
//     const isActivityModal = !isSignModal && form && (
//         form.closest('[data-bottle-form]') !== null ||
//         form.closest('[data-diaper-form]') !== null ||
//         form.closest('[data-sleep-form]') !== null ||
//         form.closest('[data-activity-form]') !== null ||
//         form.closest('[data-message-form]') !== null ||
//         form.closest('[data-solid-form]') !== null ||
//         form.closest('[data-potty-form]') !== null ||
//         form.closest('[data-cup-form]') !== null ||
//         form.closest('[data-photo-form]') !== null ||
//         form.closest('[data-diary-form]') !== null ||
//         form.closest('[data-health-form]') !== null ||
//         form.closest('[data-temperature-form]') !== null ||
//         form.closest('[data-medicine-form]') !== null ||
//         form.closest('[data-medicine-reminder-form]') !== null ||
//         form.closest('[data-vaccine-form]') !== null ||
//         form.closest('[data-doctor-visit-form]') !== null ||
//         form.closest('[data-height-form]') !== null ||
//         form.closest('[data-weight-form]') !== null ||
//         form.closest('[data-head-size-form]') !== null ||
//         form.closest('[data-teething-form]') !== null ||
//         form.closest('[data-mood-form]') !== null ||
//         form.closest('[data-milestone-form]') !== null ||
//         form.closest('[data-document-form]') !== null ||
//         form.closest('[data-incident-form]') !== null ||
//         form.closest('[data-need-form]') !== null ||
//         form.closest('[data-behavior-form]') !== null ||
//         form.closest('[data-lesson-form]') !== null ||
//         form.closest('[data-observation-form]') !== null ||
//         form.closest('[data-nursing-form]') !== null ||
//         form.closest('[data-pumping-form]') !== null ||
//         form.closest('[data-bath-form]') !== null
//     );
    
//     // Debug logging
//     console.log('Rendering container:', { 
//         isSignInModal, 
//         isSignOutModal, 
//         isActivityModal,
//         childrenCount: children?.length || 0,
//         signedInCount: children?.filter(c => c.is_signed_in === true).length || 0
//     });
    
//     if (!children || !Array.isArray(children) || children.length === 0) {
//         container.innerHTML = '<div class="text-muted small">No children available.</div>';
//         return;
//     }
    
//     let filteredChildren = [...children];
    
//     // For Sign IN Modal: ONLY show children who are NOT signed in
//     if (isSignInModal) {
//         filteredChildren = children.filter(child => child.is_signed_in === false);
//         if (filteredChildren.length === 0) {
//             container.innerHTML = '<div class="text-muted small text-success">✅ All children are already signed in.</div>';
//             return;
//         }
//     }
//     // For Sign OUT Modal: ONLY show children who ARE signed in
//     else if (isSignOutModal) {
//         filteredChildren = children.filter(child => child.is_signed_in === true);
//         if (filteredChildren.length === 0) {
//             container.innerHTML = '<div class="text-muted small text-warning">⚠️ No children are currently signed in.</div>';
//             return;
//         }
//     }
//     // For Activity Modals: ONLY show signed-in children
//     else if (isActivityModal) {
//         filteredChildren = children.filter(child => child.is_signed_in === true);
//         if (filteredChildren.length === 0) {
//             container.innerHTML = '<div class="text-muted small text-warning">⚠️ No children are currently signed in. Please sign in a child first.</div>';
//             return;
//         }
//     }
    
//     // Preserve any previously selected children that are still in filtered list
//     const selectedIds = Array.from(container.querySelectorAll(
//             `input[name="${config.inputName}"]:checked`))
//         .map((input) => String(input.value));
//     const availableIds = new Set(filteredChildren.map((child) => String(child.id)));
//     const preservedSelectedIds = selectedIds.filter((id) => availableIds.has(id));
    
//     let checkedIds = new Set(preservedSelectedIds);
    
//     container.innerHTML = filteredChildren
//         .map((child) => buildMessageChildMarkup(child, config, checkedIds.has(String(child.id))))
//         .join('');
// };

            const syncAllRoomInputs = () => {
                const roomId = roomSelect ? roomSelect.value : '';

                document.querySelectorAll('form input[name="room_id"]').forEach((input) => {
                    input.value = roomId;
                });
            };

            registerMessageChildContainers();
            let modal = null;
            if (trigger && modalElement && window.bootstrap) {
                modal = new window.bootstrap.Modal(modalElement);
                trigger.addEventListener('click', () => modal.show());
            }
            const bottleTrigger = document.querySelector('[data-bottle-trigger]');
            let bottleModal = null;
            if (bottleTrigger && bottleModalElement && window.bootstrap) {
                bottleModal = new window.bootstrap.Modal(bottleModalElement);
                bottleTrigger.addEventListener('click', async () => {
                    await syncBottleLabelsForRoom();
                    bottleModal.show();
                });
            }
          const sleepTrigger = document.querySelector('[data-sleep-trigger]');
let sleepModal = null;
if (sleepTrigger && sleepModalElement && window.bootstrap) {
    sleepModal = new window.bootstrap.Modal(sleepModalElement);
    sleepTrigger.addEventListener('click', async () => {
        // Pass true to skip UI refresh - we just need fresh data
        await refreshChildrenForRoom(true);
        resetSleepFlowContext();
        sleepModal.show();
    });
    sleepModalElement.addEventListener('hidden.bs.modal', () => {
        if (sleepForm) {
            sleepForm.reset();
        }
        if (sleepNoteInput) {
            sleepNoteInput.value = '';
        }
        clearSleepManualSelectionFlags();
        resetSleepFlowContext();
        // Don't refresh children here - that causes the flicker
    });
}
            const activityTrigger = document.querySelector('[data-activity-trigger]');
            let activityModal = null;
            if (activityTrigger && activityModalElement && window.bootstrap) {
                activityModal = new window.bootstrap.Modal(activityModalElement);
                activityTrigger.addEventListener('click', async () => {
                    await syncActivityLabelsForRoom();
                    activityModal.show();
                });
            }
            const photoTrigger = document.querySelector('[data-photo-trigger]');
            const diaryTrigger = document.querySelector('[data-diary-trigger]');
            const solidTrigger = document.querySelector('[data-solid-trigger]');
            const pottyTrigger = document.querySelector('[data-potty-trigger]');
            const cupTrigger = document.querySelector('[data-cup-trigger]');
            const healthTrigger = document.querySelector('[data-health-trigger]');
            const tempTrigger = document.querySelector('[data-temp-trigger]');
            const medicineTrigger = document.querySelector('[data-medicine-trigger]');
            const vaccineTrigger = document.querySelector('[data-vaccine-trigger]');
            const doctorVisitTrigger = document.querySelector('[data-doctor-visit-trigger]');
            const heightTrigger = document.querySelector('[data-height-trigger]');
            const weightTrigger = document.querySelector('[data-weight-trigger]');
            const headSizeTrigger = document.querySelector('[data-head-size-trigger]');
            const teethingTrigger = document.querySelector('[data-teething-trigger]');
            const moodTrigger = document.querySelector('[data-mood-trigger]');
            const milestoneTrigger = document.querySelector('[data-milestone-trigger]');
            const documentTrigger = document.querySelector('[data-document-trigger]');
            const incidentTrigger = document.querySelector('[data-incident-trigger]');
            const needTrigger = document.querySelector('[data-need-trigger]');
            const behaviorTrigger = document.querySelector('[data-behavior-trigger]');
            const lessonTrigger = document.querySelector('[data-lesson-trigger]');
            const nameToFaceTrigger = document.querySelector('[data-name-to-face-trigger]');
            const nursingTrigger = document.querySelector('[data-nursing-trigger]');
            const pumpingTrigger = document.querySelector('[data-pumping-trigger]');
            const bathTrigger = document.querySelector('[data-bath-trigger]');
            const observationTrigger = document.querySelector('[data-observation-trigger]');
            let signInModal = null;
            let signOutModal = null;
            let photoModal = null;
            let diaryModal = null;
            let solidModal = null;
            let pottyModal = null;
            let cupModal = null;
            let healthModal = null;
            let tempModal = null;
            let medicineModal = null;
            let medicineReminderModal = null;
            let vaccineModal = null;
            let doctorVisitModal = null;
            let heightModal = null;
            let weightModal = null;
            let headSizeModal = null;
            let teethingModal = null;
            let moodModal = null;
            let milestoneModal = null;
            let documentModal = null;
            let incidentModal = null;
            let needModal = null;
            let behaviorModal = null;
            let lessonModal = null;
            let nameToFaceModal = null;
            let nursingModal = null;
            let pumpingModal = null;
            let bathModal = null;
            let observationModal = null;
            let diaperModal = null;
            if (signInModalElement && window.bootstrap) {
                signInModal = new window.bootstrap.Modal(signInModalElement);
            }
            if (signOutModalElement && window.bootstrap) {
                signOutModal = new window.bootstrap.Modal(signOutModalElement);
            }
            if (medicineReminderModalElement && window.bootstrap) {
                medicineReminderModal = new window.bootstrap.Modal(medicineReminderModalElement);
            }
            if (photoTrigger && photoModalElement && window.bootstrap) {
                photoModal = new window.bootstrap.Modal(photoModalElement);
                photoTrigger.addEventListener('click', () => photoModal.show());
            }
            if (diaryTrigger && diaryModalElement && window.bootstrap) {
                diaryModal = new window.bootstrap.Modal(diaryModalElement);
                diaryTrigger.addEventListener('click', () => diaryModal.show());
            }
            if (solidTrigger && solidModalElement && window.bootstrap) {
                solidModal = new window.bootstrap.Modal(solidModalElement);
                solidTrigger.addEventListener('click', async () => {
                    await syncSolidLabelsForRoom();
                    solidModal.show();
                });
            }
            if (pottyTrigger && pottyModalElement && window.bootstrap) {
                pottyModal = new window.bootstrap.Modal(pottyModalElement);
                pottyTrigger.addEventListener('click', () => pottyModal.show());
            }
            if (cupTrigger && cupModalElement && window.bootstrap) {
                cupModal = new window.bootstrap.Modal(cupModalElement);
                cupTrigger.addEventListener('click', async () => {
                    await syncCupLabelsForRoom();
                    cupModal.show();
                });
            }
            if (healthTrigger && healthModalElement && window.bootstrap) {
                healthModal = new window.bootstrap.Modal(healthModalElement);
                healthTrigger.addEventListener('click', async () => {
                    const dropdownToggle = healthTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    await syncHealthLabelsForRoom();
                    healthModal.show();
                });
            }
            if (tempTrigger && tempModalElement && window.bootstrap) {
                tempModal = new window.bootstrap.Modal(tempModalElement);
                tempTrigger.addEventListener('click', () => {
                    const dropdownToggle = tempTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    tempModal.show();
                });
            }
            if (medicineTrigger && medicineModalElement && window.bootstrap) {
                medicineModal = new window.bootstrap.Modal(medicineModalElement);
                medicineTrigger.addEventListener('click', () => {
                    const dropdownToggle = medicineTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    medicineModal.show();
                });
            }
            if (vaccineTrigger && vaccineModalElement && window.bootstrap) {
                vaccineModal = new window.bootstrap.Modal(vaccineModalElement);
                vaccineTrigger.addEventListener('click', () => {
                    const dropdownToggle = vaccineTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    vaccineModal.show();
                });
            }
            if (doctorVisitTrigger && doctorVisitModalElement && window.bootstrap) {
                doctorVisitModal = new window.bootstrap.Modal(doctorVisitModalElement);
                doctorVisitTrigger.addEventListener('click', () => {
                    const dropdownToggle = doctorVisitTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    doctorVisitModal.show();
                });
            }
            if (heightTrigger && heightModalElement && window.bootstrap) {
                heightModal = new window.bootstrap.Modal(heightModalElement);
                heightTrigger.addEventListener('click', () => {
                    const dropdownToggle = heightTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    heightModal.show();
                });
            }
            if (weightTrigger && weightModalElement && window.bootstrap) {
                weightModal = new window.bootstrap.Modal(weightModalElement);
                weightTrigger.addEventListener('click', () => {
                    const dropdownToggle = weightTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    weightModal.show();
                });
            }
            if (headSizeTrigger && headSizeModalElement && window.bootstrap) {
                headSizeModal = new window.bootstrap.Modal(headSizeModalElement);
                headSizeTrigger.addEventListener('click', () => {
                    const dropdownToggle = headSizeTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    headSizeModal.show();
                });
            }
            if (teethingTrigger && teethingModalElement && window.bootstrap) {
                teethingModal = new window.bootstrap.Modal(teethingModalElement);
                teethingTrigger.addEventListener('click', () => {
                    const dropdownToggle = teethingTrigger.closest('.dropdown')?.querySelector(
                        '[data-bs-toggle="dropdown"]');
                    if (dropdownToggle && window.bootstrap.Dropdown) {
                        const dropdown = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                        dropdown.hide();
                    }
                    const mapPanel = document.querySelector('[data-teething-map-panel]');
                    const detailPanel = document.querySelector('[data-teething-detail]');
                    if (mapPanel) {
                        mapPanel.classList.remove('d-none');
                    }
                    if (detailPanel) {
                        detailPanel.classList.add('d-none');
                    }
                    document.querySelectorAll('[data-teething-detail-only]').forEach((element) => {
                        element.classList.add('d-none');
                    });
                    teethingModal.show();
                });
            }
            const moodModalElement = document.getElementById('moodModal');
            if (moodTrigger && moodModalElement && window.bootstrap) {
                moodModal = new window.bootstrap.Modal(moodModalElement);
                moodTrigger.addEventListener('click', async () => {
                    await syncMoodLabelsForRoom();
                    moodModal.show();
                });
            }
            const milestoneModalElement = document.getElementById('milestoneModal');
            if (milestoneTrigger && milestoneModalElement && window.bootstrap) {
                milestoneModal = new window.bootstrap.Modal(milestoneModalElement);
                milestoneTrigger.addEventListener('click', async () => {
                    await syncMilestoneLabelsForRoom();
                    milestoneModal.show();
                });
            }
            const documentModalElement = document.getElementById('documentModal');
            if (documentTrigger && documentModalElement && window.bootstrap) {
                documentModal = new window.bootstrap.Modal(documentModalElement);
                documentTrigger.addEventListener('click', () => {
                    hideDocumentError();
                    documentModal.show();
                });
            }
            const incidentModalElement = document.getElementById('incidentModal');
            if (incidentTrigger && incidentModalElement && window.bootstrap) {
                incidentModal = new window.bootstrap.Modal(incidentModalElement);
                incidentTrigger.addEventListener('click', () => {
                    incidentModal.show();
                });
            }
            const needModalElement = document.getElementById('needModal');
            if (needTrigger && needModalElement && window.bootstrap) {
                needModal = new window.bootstrap.Modal(needModalElement);
                needTrigger.addEventListener('click', async () => {
                    await syncNeedLabelsForRoom();
                    needModal.show();
                });
            }
            const behaviorModalElement = document.getElementById('behaviorModal');
            if (behaviorTrigger && behaviorModalElement && window.bootstrap) {
                behaviorModal = new window.bootstrap.Modal(behaviorModalElement);
                behaviorTrigger.addEventListener('click', async () => {
                    await syncBehaviorLabelsForRoom();
                    behaviorModal.show();
                });
            }
            const lessonModalElement = document.getElementById('lessonModal');
            if (lessonTrigger && lessonModalElement && window.bootstrap) {
                lessonModal = new window.bootstrap.Modal(lessonModalElement);
                lessonTrigger.addEventListener('click', () => {
                    lessonModal.show();
                });
            }
            const nameToFaceModalElement = document.getElementById('nameToFaceModal');
            if (nameToFaceTrigger && nameToFaceModalElement && window.bootstrap) {
                nameToFaceModal = new window.bootstrap.Modal(nameToFaceModalElement);
                nameToFaceTrigger.addEventListener('click', () => {
                    nameToFaceModal.show();
                });
            }
            const nursingModalElement = document.getElementById('nursingModal');
            if (nursingTrigger && nursingModalElement && window.bootstrap) {
                nursingModal = new window.bootstrap.Modal(nursingModalElement);
                nursingTrigger.addEventListener('click', () => {
                    nursingModal.show();
                });
            }
            const pumpingModalElement = document.getElementById('pumpingModal');
            if (pumpingTrigger && pumpingModalElement && window.bootstrap) {
                pumpingModal = new window.bootstrap.Modal(pumpingModalElement);
                pumpingTrigger.addEventListener('click', () => {
                    pumpingModal.show();
                });
            }
            const bathModalElement = document.getElementById('bathModal');
            if (bathTrigger && bathModalElement && window.bootstrap) {
                bathModal = new window.bootstrap.Modal(bathModalElement);
                bathTrigger.addEventListener('click', async () => {
                    await syncBathLabelsForRoom();
                    bathModal.show();
                });
            }
            const observationModalElement = document.getElementById('observationModal');
            if (observationTrigger && observationModalElement && window.bootstrap) {
                observationModal = new window.bootstrap.Modal(observationModalElement);
                observationTrigger.addEventListener('click', () => {
                    observationModal.show();
                });
            }

            // Quick actions are re-rendered via AJAX when changing rooms, so we use event delegation
            // to keep buttons working after the DOM updates.
            const quickActionsEl = document.getElementById('quickActions');
            const hideAnyDropdown = (el) => {
                const dropdownToggle = el?.closest('.dropdown')?.querySelector('[data-bs-toggle="dropdown"]');
                if (dropdownToggle && window.bootstrap?.Dropdown) {
                    const dd = window.bootstrap.Dropdown.getOrCreateInstance(dropdownToggle);
                    dd.hide();
                }
            };
            const selectChildInForm = (formSelector, childId, action = '') => {
                const form = typeof formSelector === 'string' ? document.querySelector(formSelector) : formSelector;
                const scopedChildId = String(childId || '').trim();
                if (!form || !scopedChildId) {
                    return false;
                }

                const childInputs = Array.from(form.querySelectorAll(
                    'input[type="checkbox"], input[type="radio"]'
                )).filter((input) => /(?:^children|\w+_children)\[\]$/.test(input.name || ''));
                const targetInput = childInputs.find((input) => String(input.value) === scopedChildId);
                const modalElement = form.closest('.modal');

                if (!targetInput) {
                    delete form.dataset.scopedChildId;
                    delete form.dataset.scopedChildAction;
                    if (modalElement) {
                        delete modalElement.dataset.scopedChildId;
                        delete modalElement.dataset.scopedChildAction;
                    }
                    return false;
                }

                childInputs.forEach((input) => {
                    const shouldCheck = input === targetInput;
                    if (input.checked !== shouldCheck) {
                        input.checked = shouldCheck;
                        input.dispatchEvent(new Event('change', {
                            bubbles: true
                        }));
                    }
                });
                targetInput.checked = true;
                form.dataset.scopedChildId = scopedChildId;
                if (action) {
                    form.dataset.scopedChildAction = action;
                } else {
                    delete form.dataset.scopedChildAction;
                }
                if (modalElement) {
                    modalElement.dataset.scopedChildId = scopedChildId;
                    if (action) {
                        modalElement.dataset.scopedChildAction = action;
                    } else {
                        delete modalElement.dataset.scopedChildAction;
                    }
                }
                targetInput.dispatchEvent(new Event('change', {
                    bubbles: true
                }));
                targetInput.dispatchEvent(new Event('input', {
                    bubbles: true
                }));
                if (typeof syncChildDependentUi === 'function') {
                    syncChildDependentUi();
                }

                return true;
            };
            const childQuickActionsModalElement = document.getElementById('childQuickActionsModal');
            const childMoreActions = childQuickActionsModalElement?.querySelector('[data-child-more-actions]');
            const childMoreTitle = childQuickActionsModalElement?.querySelector('[data-child-more-title]');
            const childQuickActionsModal = childQuickActionsModalElement && window.bootstrap ?
                new window.bootstrap.Modal(childQuickActionsModalElement) :
                null;
            const childQuickActionConfigs = {
                sign_in: {
                    selector: '[data-sign-in-trigger]',
                    signKind: 'sign_in',
                },
                sign_out: {
                    selector: '[data-sign-out-trigger]',
                    signKind: 'sign_out',
                },
                reminder: {
                    selector: '[data-reminder-trigger]',
                    instance: () => medicineReminderModal,
                    // From a child's actions the reminder is saved for that child.
                    beforeShow: (childId = '') => {
                        prepareMedicineReminderFormForCreate();
                        window.setMedicineReminderChildren?.(childId ? [childId] : []);
                    },
                },
                message: {
                    selector: '[data-message-trigger]',
                    formSelector: '[data-message-form]',
                    instance: () => modal,
                },
                bottle: {
                    selector: '[data-bottle-trigger]',
                    formSelector: '[data-bottle-form]',
                    instance: () => bottleModal,
                    beforeShow: () => syncBottleLabelsForRoom(),
                },
                diaper: {
                    selector: '[data-diaper-trigger]',
                    formSelector: '[data-diaper-form]',
                    instance: () => diaperModal,
                },
                photo: {
                    selector: '[data-photo-trigger]',
                    formSelector: '[data-photo-form]',
                    instance: () => photoModal,
                },
                diary: {
                    selector: '[data-diary-trigger]',
                    formSelector: '[data-diary-form]',
                    instance: () => diaryModal,
                },
                solid: {
                    selector: '[data-solid-trigger]',
                    formSelector: '[data-solid-form]',
                    instance: () => solidModal,
                    beforeShow: () => syncSolidLabelsForRoom(),
                },
                potty: {
                    selector: '[data-potty-trigger]',
                    formSelector: '[data-potty-form]',
                    instance: () => pottyModal,
                },
                cup: {
                    selector: '[data-cup-trigger]',
                    formSelector: '[data-cup-form]',
                    instance: () => cupModal,
                    beforeShow: () => syncCupLabelsForRoom(),
                },
                sleep: {
                    selector: '[data-sleep-trigger]',
                    formSelector: '[data-sleep-form]',
                    instance: () => sleepModal,
                    beforeShow: () => resetSleepFlowContext(),
                },
                activity: {
                    selector: '[data-activity-trigger]',
                    formSelector: '[data-activity-form]',
                    instance: () => activityModal,
                    beforeShow: () => syncActivityLabelsForRoom(),
                },
                health: {
                    selector: '[data-health-trigger]',
                    formSelector: '[data-health-form]',
                    instance: () => healthModal,
                    beforeShow: () => syncHealthLabelsForRoom(),
                },
                temperature: {
                    selector: '[data-temp-trigger]',
                    formSelector: '[data-temperature-form]',
                    instance: () => tempModal,
                },
                medicine: {
                    selector: '[data-medicine-trigger]',
                    formSelector: '[data-medicine-form]',
                    instance: () => medicineModal,
                },
                vaccine: {
                    selector: '[data-vaccine-trigger]',
                    formSelector: '[data-vaccine-form]',
                    instance: () => vaccineModal,
                },
                doctor_visit: {
                    selector: '[data-doctor-visit-trigger]',
                    formSelector: '[data-doctor-visit-form]',
                    instance: () => doctorVisitModal,
                },
                height: {
                    selector: '[data-height-trigger]',
                    formSelector: '[data-height-form]',
                    instance: () => heightModal,
                },
                weight: {
                    selector: '[data-weight-trigger]',
                    formSelector: '[data-weight-form]',
                    instance: () => weightModal,
                },
                head_size: {
                    selector: '[data-head-size-trigger]',
                    formSelector: '[data-head-size-form]',
                    instance: () => headSizeModal,
                },
                teething: {
                    selector: '[data-teething-trigger]',
                    formSelector: '[data-teething-form]',
                    instance: () => teethingModal,
                },
                mood: {
                    selector: '[data-mood-trigger]',
                    formSelector: '[data-mood-form]',
                    instance: () => moodModal,
                    beforeShow: () => syncMoodLabelsForRoom(),
                },
                milestone: {
                    selector: '[data-milestone-trigger]',
                    formSelector: '[data-milestone-form]',
                    instance: () => milestoneModal,
                    beforeShow: () => syncMilestoneLabelsForRoom(),
                },
                document: {
                    selector: '[data-document-trigger]',
                    formSelector: '[data-document-form]',
                    instance: () => documentModal,
                },
                incident: {
                    selector: '[data-incident-trigger]',
                    formSelector: '[data-incident-form]',
                    instance: () => incidentModal,
                },
                need: {
                    selector: '[data-need-trigger]',
                    formSelector: '[data-need-form]',
                    instance: () => needModal,
                    beforeShow: () => syncNeedLabelsForRoom(),
                },
                behavior: {
                    selector: '[data-behavior-trigger]',
                    formSelector: '[data-behavior-form]',
                    instance: () => behaviorModal,
                    beforeShow: () => syncBehaviorLabelsForRoom(),
                },
                lesson: {
                    selector: '[data-lesson-trigger]',
                    formSelector: '[data-lesson-form]',
                    instance: () => lessonModal,
                },
                observation: {
                    selector: '[data-observation-trigger]',
                    formSelector: '[data-observation-form]',
                    instance: () => observationModal,
                },
                name_to_face: {
                    selector: '[data-name-to-face-trigger]',
                    instance: () => nameToFaceModal,
                    generalOnly: true,
                },
                nursing: {
                    selector: '[data-nursing-trigger]',
                    formSelector: '[data-nursing-form]',
                    instance: () => nursingModal,
                },
                pumping: {
                    selector: '[data-pumping-trigger]',
                    formSelector: '[data-pumping-form]',
                    instance: () => pumpingModal,
                },
                bath: {
                    selector: '[data-bath-trigger]',
                    formSelector: '[data-bath-form]',
                    instance: () => bathModal,
                    beforeShow: () => syncBathLabelsForRoom(),
                },
            };
            const getChildActionSource = (config) => quickActionsEl?.querySelector(config.selector || '');
            const renderChildMoreActions = () => {
                if (!childMoreActions) {
                    return;
                }

                const isGeneralMode = childQuickActionsModalElement?.dataset?.actionMode === 'general';
                const childStatus = childQuickActionsModalElement?.dataset?.childStatus || '';
                const buttons = Object.entries(childQuickActionConfigs)
                    // Observation, milestone and document are added from Tracking > Learning Evidence.
                    .filter(([action]) => !['observation', 'milestone', 'document'].includes(action))
                    .filter(([, config]) => isGeneralMode || !config.generalOnly)
                    .filter(([action]) => isGeneralMode || !['photo', 'solid', 'sleep'].includes(action))
                    .filter(([action]) => isGeneralMode || action !== 'sign_in' || childStatus !== 'present')
                    .filter(([action]) => isGeneralMode || action !== 'sign_out' || childStatus === 'present')
                    .map(([action, config]) => {
                        const source = getChildActionSource(config);
                        if (!source) {
                            return '';
                        }

                        const label = (source.querySelector('.home-action-label')?.textContent ||
                            source.textContent ||
                            action.replaceAll('_', ' ')).trim();
                        const iconSource = source.querySelector('.home-action-icon, .nf-medical-icon');
                        const iconMarkup = iconSource?.innerHTML?.trim() ||
                            '<i class="fa-solid fa-circle-plus" aria-hidden="true"></i>';

                        return `<button type="button" class="nf-child-more-action" data-child-more-action="${escapeHtml(action)}">
                                    <span class="nf-child-more-action-icon">${iconMarkup}</span>
                                    <span>${escapeHtml(label)}</span>
                                </button>`;
                    })
                    .filter(Boolean);

                childMoreActions.innerHTML = buttons.length ?
                    buttons.join('') :
                    '<div class="text-muted small">No more actions available.</div>';
            };
            const openConfiguredChildAction = async (action, childId = '') => {
                const config = childQuickActionConfigs[action];
                if (!config) {
                    return;
                }
                const scopedChildId = String(childId || '').trim();

                if (config.signKind) {
                    await openSignModal(config.signKind, scopedChildId || null);
                    return;
                }

                if (config.formSelector && scopedChildId) {
                    const actionForm = document.querySelector(config.formSelector);
                    const modalElement = actionForm?.closest('.modal');
                    if (actionForm) {
                        actionForm.dataset.scopedChildId = scopedChildId;
                        actionForm.dataset.scopedChildAction = action;
                    }
                    if (modalElement) {
                        modalElement.dataset.scopedChildId = scopedChildId;
                        modalElement.dataset.scopedChildAction = action;
                    }
                }

                // Select from the already-rendered form first so the modal can open
                // immediately. Only refresh if the selected child is not available.
                let selected = config.formSelector && scopedChildId ?
                    selectChildInForm(config.formSelector, scopedChildId, action) :
                    true;
                if (!selected) {
                    if (scopedChildId) {
                        void openSignModal('sign_in', scopedChildId);
                    }
                    return;
                }

                config.instance()?.show?.();
                // Label synchronisation can continue after the modal is visible.
                if (typeof config.beforeShow === 'function') {
                    void Promise.resolve(config.beforeShow(scopedChildId)).catch(() => {});
                }
            };
            const openGeneralQuickActions = () => {
                if (!childQuickActionsModal || !childQuickActionsModalElement) {
                    return;
                }

                childQuickActionsModalElement.dataset.actionMode = 'general';
                delete childQuickActionsModalElement.dataset.childId;
                delete childQuickActionsModalElement.dataset.childStatus;
                if (childMoreTitle) {
                    childMoreTitle.textContent = 'Quick Actions';
                }
                renderChildMoreActions();
                childQuickActionsModal.show();
            };
            const openChildMoreActions = (button) => {
                if (!childQuickActionsModal || !childQuickActionsModalElement) {
                    return;
                }

                const childId = button?.dataset?.childId || '';
                const childName = button?.closest('.nf-child-card')?.querySelector('.nf-child-name')?.textContent?.trim() ||
                    'child';
                const childStatus = button?.closest('.nf-child-card')?.dataset?.childStatus || '';

                childQuickActionsModalElement.dataset.actionMode = 'child';
                childQuickActionsModalElement.dataset.childId = childId;
                childQuickActionsModalElement.dataset.childStatus = childStatus;
                if (childMoreTitle) {
                    childMoreTitle.textContent = `Actions for ${childName}`;
                }
                renderChildMoreActions();
                childQuickActionsModal.show();
            };
            const openChildQuickAction = async (button) => {
                const action = button?.dataset?.childQuickAction || 'more';
                const childId = button?.dataset?.childId || '';

                if (action === 'more') {
                    openChildMoreActions(button);
                    return;
                }

                await openConfiguredChildAction(action, childId);
            };
            childMoreActions?.addEventListener('click', (event) => {
                const button = event.target.closest('[data-child-more-action]');
                if (!button || !childQuickActionsModalElement) {
                    return;
                }

                event.preventDefault();
                const action = button.dataset.childMoreAction || '';
                const childId = childQuickActionsModalElement.dataset.childId || '';
                childQuickActionsModal?.hide?.();
                window.setTimeout(() => {
                    void openConfiguredChildAction(action, childId);
                }, 180);
            });
            childrenOverviewCard?.addEventListener('click', (event) => {
                const button = event.target.closest('[data-child-quick-action]');
                if (!button) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();
                void openChildQuickAction(button);
            });
            document.querySelector('[data-quick-add-trigger]')?.addEventListener('click', (event) => {
                event.preventDefault();
                openGeneralQuickActions();
            });
            if (quickActionsEl) {
                quickActionsEl.addEventListener('click', async (event) => {
                    const target = event.target;
                    if (!target) {
                        return;
                    }
                    if (target.closest('[data-sign-in-trigger]')) {
                        event.preventDefault();
                        void openSignModal('sign_in');
                        return;
                    }
                    if (target.closest('[data-sign-out-trigger]')) {
                        event.preventDefault();
                        void openSignModal('sign_out');
                        return;
                    }
                    if (target.closest('[data-reminder-trigger]')) {
                        event.preventDefault();
                        prepareMedicineReminderFormForCreate();
                        medicineReminderModal?.show?.();
                        return;
                    }
                    const open = async (selector, instance, shouldHideDropdown = false, beforeShow = null) => {
                        const btn = target.closest(selector);
                        if (!btn) {
                            return false;
                        }
                        event.preventDefault();
                        if (shouldHideDropdown) {
                            hideAnyDropdown(btn);
                        }
                        if (beforeShow) {
                            await beforeShow();
                        }
                        instance?.show?.();
                        return true;
                    };

                    if (
                        await open('[data-message-trigger]', modal) ||
                        await open('[data-bottle-trigger]', bottleModal, false, syncBottleLabelsForRoom) ||
                        await open('[data-diaper-trigger]', diaperModal) ||
                        await open('[data-sleep-trigger]', sleepModal) ||
                        await open('[data-activity-trigger]', activityModal, false, syncActivityLabelsForRoom) ||
                        await open('[data-photo-trigger]', photoModal) ||
                        await open('[data-diary-trigger]', diaryModal) ||
                        await open('[data-solid-trigger]', solidModal, false, syncSolidLabelsForRoom) ||
                        await open('[data-potty-trigger]', pottyModal) ||
                        await open('[data-cup-trigger]', cupModal, false, syncCupLabelsForRoom) ||
                        await open('[data-health-trigger]', healthModal, true, syncHealthLabelsForRoom) ||
                        await open('[data-temp-trigger]', tempModal, true) ||
                        await open('[data-medicine-trigger]', medicineModal, true) ||
                        await open('[data-vaccine-trigger]', vaccineModal, true) ||
                        await open('[data-doctor-visit-trigger]', doctorVisitModal, true) ||
                        await open('[data-height-trigger]', heightModal, true) ||
                        await open('[data-weight-trigger]', weightModal, true) ||
                        await open('[data-head-size-trigger]', headSizeModal, true) ||
                        await open('[data-teething-trigger]', teethingModal, true) ||
                        await open('[data-mood-trigger]', moodModal, false, syncMoodLabelsForRoom) ||
                        await open('[data-milestone-trigger]', milestoneModal, false, syncMilestoneLabelsForRoom) ||
                        await open('[data-document-trigger]', documentModal) ||
                        await open('[data-incident-trigger]', incidentModal) ||
                        await open('[data-need-trigger]', needModal, false, syncNeedLabelsForRoom) ||
                        await open('[data-behavior-trigger]', behaviorModal, false, syncBehaviorLabelsForRoom) ||
                        await open('[data-lesson-trigger]', lessonModal) ||
                        await open('[data-observation-trigger]', observationModal) ||
                        await open('[data-name-to-face-trigger]', nameToFaceModal) ||
                        await open('[data-nursing-trigger]', nursingModal) ||
                        await open('[data-pumping-trigger]', pumpingModal) ||
                        await open('[data-bath-trigger]', bathModal, false, syncBathLabelsForRoom)
                    ) {
                        return;
                    }
                });
            }

            // Log form choices are changed in Settings > Customise Labels, not from the forms.

            // Feed row "..." menus: the feed scrolls and the dashboard clips its edges, so an open menu
            // was cut off. While open, the menu sits at the end of <body>; it goes back to its row when
            // it closes, and a click on Edit/Delete is replayed from the row so the feed handlers see it.
            const feedMenuHome = new WeakMap();
            const returnFeedMenu = (menu) => {
                const home = feedMenuHome.get(menu);
                if (home && menu.parentElement !== home) home.appendChild(menu);
            };
            document.addEventListener('show.bs.dropdown', (event) => {
                const wrap = event.target.closest?.('.home-feed-actions');
                const menu = wrap?.querySelector(':scope > .dropdown-menu');
                if (!menu) return;
                feedMenuHome.set(menu, wrap);
                if (!menu.dataset.nfFeedMenu) {
                    menu.dataset.nfFeedMenu = '1';
                    menu.addEventListener('click', (clickEvent) => {
                        const item = clickEvent.target.closest('.dropdown-item');
                        if (!item || menu.parentElement !== document.body) return;
                        clickEvent.preventDefault();
                        clickEvent.stopPropagation();
                        window.bootstrap?.Dropdown.getInstance(feedMenuHome.get(menu)?.querySelector('[data-bs-toggle="dropdown"]'))?.hide();
                        returnFeedMenu(menu);
                        // Next tick: a click() inside the same element's click is ignored by browsers.
                        setTimeout(() => item.click(), 0);
                    });
                }
                document.body.appendChild(menu);
            });
            document.addEventListener('hidden.bs.dropdown', (event) => {
                const toggle = event.target;
                if (!toggle.closest?.('.home-feed-actions')) return;
                const menu = window.bootstrap?.Dropdown.getInstance(toggle)?._menu;
                if (menu) returnFeedMenu(menu);
            });

            const healthForm = document.querySelector('[data-health-form]');
            const healthInput = document.querySelector('[data-health-images]');
            const healthPreview = document.querySelector('[data-health-preview]');
            const healthRemoveInputs = document.querySelector('[data-health-remove-inputs]');
            const healthNoteInput = document.querySelector('[data-health-note]');
            const healthAddNote = document.querySelector('[data-health-add-note]');
            const healthNoteTextarea = document.querySelector('[data-health-note-textarea]');
            const healthNoteExtra = document.querySelector('[data-health-note-extra]');
            const healthPrivateNotes = document.querySelector('[data-health-private-notes]');
            const healthDateButton = document.querySelector('[data-health-date]');
            const healthTimeButton = document.querySelector('[data-health-time]');
            const healthDateInput = document.querySelector('[data-health-date-input]');
            const healthTimeInput = document.querySelector('[data-health-time-input]');
            if (healthDateButton && healthDateInput) {
                healthDateButton.addEventListener('click', () => {
                    if (healthDateInput.showPicker) {
                        healthDateInput.showPicker();
                    } else {
                        healthDateInput.focus();
                    }
                });
                healthDateInput.addEventListener('change', () => {
                    healthDateButton.textContent = healthDateInput.value || 'Today';
                });
            }
            if (healthTimeButton && healthTimeInput) {
                healthTimeButton.addEventListener('click', () => {
                    if (healthTimeInput.showPicker) {
                        healthTimeInput.showPicker();
                    } else {
                        healthTimeInput.focus();
                    }
                });
                healthTimeInput.addEventListener('change', () => {
                    healthTimeButton.textContent = formatTime(healthTimeInput.value);
                });
            }
            const ensureHealthInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `health-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendHealthPreview = (input) => {
                if (!healthPreview) {
                    return;
                }
                const inputId = ensureHealthInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = healthForm?.querySelector(
                            `.health-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    healthPreview.appendChild(wrapper);
                });
            };
            const preserveHealthInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.health-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'health-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureHealthInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.healthImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendHealthPreview(freshInput);
                    preserveHealthInput(freshInput);
                });
            };
            if (healthInput) {
                healthInput.addEventListener('change', () => {
                    appendHealthPreview(healthInput);
                    preserveHealthInput(healthInput);
                });
            }
            if (healthAddNote && healthNoteTextarea) {
                healthAddNote.addEventListener('click', () => {
                    healthAddNote.classList.add('d-none');
                    healthNoteTextarea.classList.remove('d-none');
                    const textarea = healthNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            const buildHealthNote = () => {
                if (!healthNoteInput) return;

                const selectedChildren = document.querySelectorAll('input[name="health_children[]"]:checked');
                const labelMap = {
                    coughing: 'Coughing',
                    runny_nose: 'Runny nose',
                    stuffy_nose: 'Stuffy nose',
                    vomit: 'Vomit',
                    pink_eye: 'Pink eye',
                    fever: 'Fever',
                    wheezing: 'Wheezing',
                    itching: 'Itching',
                    drooling: 'Drooling',
                    diarrhea: 'Diarrhea',
                    skin_rash: 'Skin rash',
                    scratching: 'Scratching',
                    teething: 'Teething',
                    congestion: 'Congestion'
                };
                const selectedHealthInputs = Array.from(document.querySelectorAll(
                    '#healthModal input[name="health_type[]"]:checked, #healthModal input[name="health_type"]:checked'
                ));
                const healthLabels = selectedHealthInputs.map((input) => {
                    const label = input.closest('.form-check')?.querySelector('.form-check-label')
                        ?.textContent?.trim();
                    return label || labelMap[input.value] || input.value.replace(/_/g, ' ');
                });
                const healthText = healthLabels.length ? healthLabels.join(', ') : 'Health update';

                if (selectedChildren.length === 0) {
                    healthNoteInput.value = `No child selected - ${healthText}`;
                } else if (selectedChildren.length === 1) {
                    const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                            '.message-child-name')
                        ?.textContent?.trim() || 'Child';
                    healthNoteInput.value = `${nameValue}: ${healthText}`;
                } else {
                    const names = Array.from(selectedChildren).map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    healthNoteInput.value = `${names}: ${healthText}`;
                }
            };
            document.querySelectorAll('input[name="health_children[]"]').forEach((input) => {
                input.addEventListener('change', buildHealthNote);
            });
            document.querySelectorAll('input[name="health_type[]"], input[name="health_type"]').forEach((input) => {
                input.addEventListener('change', buildHealthNote);
            });
            buildHealthNote();

            if (roomSelect && healthForm) {
                const healthRoomInput = healthForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (healthRoomInput) {
                        healthRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (healthForm) {
                healthForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(healthForm);
                    try {
                        const response = await fetch(healthForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (healthModal) {
                            healthModal.hide();
                        }
                        healthForm.reset();
                        const methodInput = healthForm.querySelector('[data-health-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        healthForm.action = '{{ route('healths.store') }}';
                        if (healthPreview) {
                            healthPreview.innerHTML = '';
                        }
                        if (healthRemoveInputs) {
                            healthRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = healthForm.querySelector('.health-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (healthNoteTextarea) {
                            healthNoteTextarea.classList.add('d-none');
                        }
                        if (healthAddNote) {
                            healthAddNote.classList.remove('d-none');
                        }
                        if (healthNoteExtra) {
                            healthNoteExtra.value = '';
                        }
                        if (healthPrivateNotes) {
                            healthPrivateNotes.value = '';
                        }
                        buildHealthNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const tempForm = document.querySelector('[data-temperature-form]');
            const tempAddNoteButton = document.querySelector('[data-temp-add-note]');
            const tempNoteTextarea = document.querySelector('[data-temp-note-textarea]');
            const tempNoteExtra = document.querySelector('[data-temp-note-extra]');
            const tempPrivateNotes = document.querySelector('[data-temp-private-notes]');
            const tempValueInput = document.querySelector('[data-temp-value]');
            const tempImagesInput = document.querySelector('[data-temp-images]');
            const tempPreview = document.querySelector('[data-temp-preview]');
            const tempRemoveInputs = document.querySelector('[data-temp-remove-inputs]');
            const ensureTempInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `temp-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendTempPreview = (input) => {
                if (!tempPreview) {
                    return;
                }
                const inputId = ensureTempInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = tempForm?.querySelector(
                            `.temp-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    tempPreview.appendChild(wrapper);
                });
            };
            const preserveTempInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.temp-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'temp-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureTempInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.tempImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendTempPreview(freshInput);
                    preserveTempInput(freshInput);
                });
            };
            if (tempImagesInput) {
                tempImagesInput.addEventListener('change', () => {
                    appendTempPreview(tempImagesInput);
                    preserveTempInput(tempImagesInput);
                });
            }
            if (tempAddNoteButton && tempNoteTextarea) {
                tempAddNoteButton.addEventListener('click', () => {
                    tempAddNoteButton.classList.add('d-none');
                    tempNoteTextarea.classList.remove('d-none');
                    const textarea = tempNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            const tempDateButton = document.querySelector('[data-temp-date]');
            const tempTimeButton = document.querySelector('[data-temp-time]');
            const tempDateInput = document.querySelector('[data-temp-date-input]');
            const tempTimeInput = document.querySelector('[data-temp-time-input]');
            if (tempDateButton && tempDateInput) {
                tempDateButton.addEventListener('click', () => {
                    if (tempDateInput.showPicker) {
                        tempDateInput.showPicker();
                    } else {
                        tempDateInput.focus();
                    }
                });
                tempDateInput.addEventListener('change', () => {
                    tempDateButton.textContent = tempDateInput.value || 'Today';
                });
            }
            if (tempTimeButton && tempTimeInput) {
                tempTimeButton.addEventListener('click', () => {
                    if (tempTimeInput.showPicker) {
                        tempTimeInput.showPicker();
                    } else {
                        tempTimeInput.focus();
                    }
                });
                tempTimeInput.addEventListener('change', () => {
                    tempTimeButton.textContent = formatTime(tempTimeInput.value);
                });
            }

            const tempMainSelect = document.querySelector('[data-temp-main]');
            const tempDecimalSelect = document.querySelector('[data-temp-decimal]');
            const tempNoteInput = document.querySelector('[data-temp-note]');
            const tempUnitInputs = document.querySelectorAll('input[name="temperature_unit"]');
            const buildTempOptions = (min, max) => {
                if (!tempMainSelect) {
                    return;
                }
                tempMainSelect.innerHTML = '';
                for (let i = min; i <= max; i += 1) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = i;
                    tempMainSelect.appendChild(option);
                }
            };
            const buildTempDecimals = () => {
                if (!tempDecimalSelect) {
                    return;
                }
                tempDecimalSelect.innerHTML = '';
                for (let i = 0; i <= 9; i += 1) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = i;
                    tempDecimalSelect.appendChild(option);
                }
            };
            const getTempUnit = () => {
                return document.querySelector('input[name="temperature_unit"]:checked')?.value || 'f';
            };
            const updateTempNote = () => {
                if (!tempNoteInput || !tempMainSelect || !tempDecimalSelect) {
                    return;
                }
                const unit = getTempUnit().toUpperCase();
                const tempValue = `${tempMainSelect.value}.${tempDecimalSelect.value}`;
                tempNoteInput.value = `Temperature: ${tempValue} ${unit}`;
                if (tempValueInput) {
                    tempValueInput.value = tempValue;
                }
            };
            if (tempMainSelect && tempDecimalSelect) {
                buildTempDecimals();
                buildTempOptions(95, 112);
                tempMainSelect.value = '95';
                tempDecimalSelect.value = '0';
                tempMainSelect.addEventListener('change', updateTempNote);
                tempDecimalSelect.addEventListener('change', updateTempNote);
            }
            if (tempUnitInputs.length) {
                tempUnitInputs.forEach((input) => {
                    input.addEventListener('change', () => {
                        const isCelsius = input.value === 'c' && input.checked;
                        if (isCelsius) {
                            buildTempOptions(35, 48);
                            tempMainSelect.value = '35';
                            tempDecimalSelect.value = '0';
                        } else {
                            buildTempOptions(95, 112);
                            tempMainSelect.value = '95';
                            tempDecimalSelect.value = '0';
                        }
                        updateTempNote();
                    });
                });
            }
            updateTempNote();

            if (roomSelect && tempForm) {
                const tempRoomInput = tempForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (tempRoomInput) {
                        tempRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (tempForm) {
                tempForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    updateTempNote();
                    const formData = new FormData(tempForm);
                    try {
                        const response = await fetch(tempForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (tempModal) {
                            tempModal.hide();
                        }
                        tempForm.reset();
                        const methodInput = tempForm.querySelector('[data-temperature-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        tempForm.action = '{{ route('temperatures.store') }}';
                        if (tempPreview) {
                            tempPreview.innerHTML = '';
                        }
                        if (tempRemoveInputs) {
                            tempRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = tempForm.querySelector('.temp-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (tempNoteTextarea) {
                            tempNoteTextarea.classList.add('d-none');
                        }
                        if (tempAddNoteButton) {
                            tempAddNoteButton.classList.remove('d-none');
                        }
                        if (tempNoteExtra) {
                            tempNoteExtra.value = '';
                        }
                        if (tempPrivateNotes) {
                            tempPrivateNotes.value = '';
                        }
                        buildTempDecimals();
                        buildTempOptions(95, 112);
                        tempMainSelect.value = '95';
                        tempDecimalSelect.value = '0';
                        document.querySelector('input[name="temperature_unit"][value="f"]')
                            ?.setAttribute('checked', 'checked');
                        updateTempNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const medicineForm = document.querySelector('[data-medicine-form]');
            const medicineInput = document.querySelector('[data-medicine-images]');
            const medicinePreview = document.querySelector('[data-medicine-preview]');
            const medicineRemoveInputs = document.querySelector('[data-medicine-remove-inputs]');
            const medicineAddNoteButton = document.querySelector('[data-medicine-add-note]');
            const medicineNoteTextarea = document.querySelector('[data-medicine-note-textarea]');
            const medicineNoteExtra = document.querySelector('[data-medicine-note-extra]');
            const medicineDateButton = document.querySelector('[data-medicine-date]');
            const medicineTimeButton = document.querySelector('[data-medicine-time]');
            const medicineDateInput = document.querySelector('[data-medicine-date-input]');
            const medicineTimeInput = document.querySelector('[data-medicine-time-input]');
            const ensureMedicineInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `medicine-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendMedicinePreview = (input) => {
                if (!medicinePreview) {
                    return;
                }
                const inputId = ensureMedicineInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = medicineForm?.querySelector(
                            `.medicine-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    medicinePreview.appendChild(wrapper);
                });
            };
            const preserveMedicineInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.medicine-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'medicine-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureMedicineInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.medicineImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendMedicinePreview(freshInput);
                    preserveMedicineInput(freshInput);
                });
            };
            if (medicineInput) {
                medicineInput.addEventListener('change', () => {
                    appendMedicinePreview(medicineInput);
                    preserveMedicineInput(medicineInput);
                });
            }
            if (medicineAddNoteButton && medicineNoteTextarea) {
                medicineAddNoteButton.addEventListener('click', () => {
                    medicineAddNoteButton.classList.add('d-none');
                    medicineNoteTextarea.classList.remove('d-none');
                    const textarea = medicineNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            if (medicineDateButton && medicineDateInput) {
                medicineDateButton.addEventListener('click', () => {
                    if (medicineDateInput.showPicker) {
                        medicineDateInput.showPicker();
                    } else {
                        medicineDateInput.focus();
                    }
                });
                medicineDateInput.addEventListener('change', () => {
                    medicineDateButton.textContent = medicineDateInput.value || 'Today';
                });
            }
            if (medicineTimeButton && medicineTimeInput) {
                medicineTimeButton.addEventListener('click', () => {
                    if (medicineTimeInput.showPicker) {
                        medicineTimeInput.showPicker();
                    } else {
                        medicineTimeInput.focus();
                    }
                });
                medicineTimeInput.addEventListener('change', () => {
                    medicineTimeButton.textContent = formatTime(medicineTimeInput.value);
                });
            }
            if (roomSelect && medicineForm) {
                const medicineRoomInput = medicineForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (medicineRoomInput) {
                        medicineRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (medicineForm) {
                medicineForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(medicineForm);
                    try {
                        const response = await fetch(medicineForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (medicineModal) {
                            medicineModal.hide();
                        }
                        medicineForm.reset();
                        const methodInput = medicineForm.querySelector('[data-medicine-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        medicineForm.action = '{{ route('medicines.store') }}';
                        if (medicinePreview) {
                            medicinePreview.innerHTML = '';
                        }
                        if (medicineRemoveInputs) {
                            medicineRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = medicineForm.querySelector('.medicine-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (medicineNoteTextarea) {
                            medicineNoteTextarea.classList.add('d-none');
                        }
                        if (medicineAddNoteButton) {
                            medicineAddNoteButton.classList.remove('d-none');
                        }
                        if (medicineNoteExtra) {
                            medicineNoteExtra.value = '';
                        }
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const medicineReminderForm = document.querySelector('[data-medicine-reminder-form]');
            const medicineReminderInput = document.querySelector('[data-medicine-reminder-images]');
            const medicineReminderPreview = document.querySelector('[data-medicine-reminder-preview]');
            const medicineReminderRemoveInputs = document.querySelector('[data-medicine-reminder-remove-inputs]');
            const medicineReminderAddNoteButton = document.querySelector('[data-medicine-reminder-add-note]');
            const medicineReminderNoteTextarea = document.querySelector('[data-medicine-reminder-note-textarea]');
            const medicineReminderNoteExtra = document.querySelector('[data-medicine-reminder-note-extra]');
            const medicineReminderDailyInput = document.querySelector('[data-medicine-reminder-daily]');
            const medicineReminderDateButton = document.querySelector('[data-medicine-reminder-date]');
            const medicineReminderDateInput = document.querySelector('[data-medicine-reminder-date-input]');
            const medicineReminderTimeInput = document.querySelector('[data-medicine-reminder-time-input]');
            const medicineReminderRepeatSelect = document.querySelector('[data-medicine-reminder-repeat]');
            const medicineReminderNameInput = document.querySelector('[data-medicine-reminder-name]');
            const syncMedicineReminderDateFromHome = () => {
                if (!medicineReminderDateInput) {
                    return;
                }

                const fallbackDate = '{{ $selectedDate ?? $nurseryTodayDate }}';
                medicineReminderDateInput.value = homeDateInput?.value || fallbackDate;
            };
            // Which children a reminder is for (hidden inputs); the title names a single child.
            window.setMedicineReminderChildren = (childIds = []) => {
                if (!medicineReminderForm) {
                    return;
                }
                medicineReminderForm.querySelectorAll('[data-medicine-reminder-child]').forEach((input) => input.remove());
                const ids = (childIds || []).map((id) => String(id).trim()).filter(Boolean);
                ids.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'medicine_reminder_children[]';
                    input.value = id;
                    input.setAttribute('data-medicine-reminder-child', '');
                    medicineReminderForm.appendChild(input);
                });
                const title = medicineReminderForm.closest('.modal')?.querySelector('.modal-title');
                if (title) {
                    const childName = ids.length === 1 ?
                        document.querySelector(`[data-child-quick-action][data-child-id="${ids[0]}"]`)
                        ?.closest('.nf-child-card')?.querySelector('.nf-child-name')?.textContent?.trim() : '';
                    title.textContent = childName ? `Reminder for ${childName}` : 'Reminder';
                }
            };
            const prepareMedicineReminderFormForCreate = () => {
                if (!medicineReminderForm) {
                    return;
                }
                window.setMedicineReminderChildren([]);

                medicineReminderForm.reset();
                medicineReminderForm.action = '{{ route('medicine-reminders.store') }}';

                const methodInput = medicineReminderForm.querySelector('[data-medicine-reminder-method]');
                if (methodInput) {
                    methodInput.value = 'POST';
                }

                if (medicineReminderPreview) {
                    medicineReminderPreview.innerHTML = '';
                }
                if (medicineReminderRemoveInputs) {
                    medicineReminderRemoveInputs.innerHTML = '';
                }

                const hiddenWrap = medicineReminderForm.querySelector('.medicine-reminder-hidden-inputs');
                if (hiddenWrap) {
                    hiddenWrap.innerHTML = '';
                }

                if (medicineReminderNoteTextarea) {
                    medicineReminderNoteTextarea.classList.add('d-none');
                }
                if (medicineReminderAddNoteButton) {
                    medicineReminderAddNoteButton.classList.remove('d-none');
                }
                if (medicineReminderNoteExtra) {
                    medicineReminderNoteExtra.value = '';
                }
                if (medicineReminderDateButton) {
                    medicineReminderDateButton.textContent = 'Today';
                }
                if (medicineReminderDailyInput) {
                    medicineReminderDailyInput.checked = false;
                }
                if (medicineReminderRepeatSelect) {
                    medicineReminderRepeatSelect.value = 'once';
                }

                syncMedicineReminderDateFromHome();
            };
            const ensureMedicineReminderInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId =
                        `medicine-reminder-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendMedicineReminderPreview = (input) => {
                if (!medicineReminderPreview) {
                    return;
                }
                const inputId = ensureMedicineReminderInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = medicineReminderForm?.querySelector(
                            `.medicine-reminder-hidden-inputs input[data-input-id="${inputId}"]`
                        );
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    medicineReminderPreview.appendChild(wrapper);
                });
            };
            const preserveMedicineReminderInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.medicine-reminder-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'medicine-reminder-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureMedicineReminderInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.medicineReminderImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendMedicineReminderPreview(freshInput);
                    preserveMedicineReminderInput(freshInput);
                });
            };
            if (medicineReminderInput) {
                medicineReminderInput.addEventListener('change', () => {
                    appendMedicineReminderPreview(medicineReminderInput);
                    preserveMedicineReminderInput(medicineReminderInput);
                });
            }
            if (medicineReminderAddNoteButton && medicineReminderNoteTextarea) {
                medicineReminderAddNoteButton.addEventListener('click', () => {
                    medicineReminderAddNoteButton.classList.add('d-none');
                    medicineReminderNoteTextarea.classList.remove('d-none');
                    const textarea = medicineReminderNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            if (medicineReminderDateButton && medicineReminderDateInput) {
                medicineReminderDateButton.addEventListener('click', () => {
                    if (medicineReminderDateInput.showPicker) {
                        medicineReminderDateInput.showPicker();
                    } else {
                        medicineReminderDateInput.focus();
                    }
                });
                medicineReminderDateInput.addEventListener('change', () => {
                    medicineReminderDateButton.textContent = medicineReminderDateInput.value || 'Today';
                });
            }
            if (roomSelect && medicineReminderForm) {
                const medicineReminderRoomInput = medicineReminderForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (medicineReminderRoomInput) {
                        medicineReminderRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (medicineReminderForm) {
                medicineReminderForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    syncMedicineReminderDateFromHome();
                    if (!String(medicineReminderNameInput?.value || '').trim()) {
                        window.alert('Please enter a reminder.');
                        medicineReminderNameInput?.focus();
                        return;
                    }
                    if (!medicineReminderTimeInput?.value) {
                        window.alert('Please select a reminder time.');
                        return;
                    }
                    const formData = new FormData(medicineReminderForm);
                    try {
                        const response = await fetch(medicineReminderForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (medicineReminderModal) {
                            medicineReminderModal.hide();
                        }
                        prepareMedicineReminderFormForCreate();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }
            if (medicineReminderModalElement) {
                medicineReminderModalElement.addEventListener('hidden.bs.modal', () => {
                    prepareMedicineReminderFormForCreate();
                });
            }

            const vaccineForm = document.querySelector('[data-vaccine-form]');
            const vaccineInput = document.querySelector('[data-vaccine-images]');
            const vaccinePreview = document.querySelector('[data-vaccine-preview]');
            const vaccineRemoveInputs = document.querySelector('[data-vaccine-remove-inputs]');
            const vaccineAddNoteButton = document.querySelector('[data-vaccine-add-note]');
            const vaccineNoteTextarea = document.querySelector('[data-vaccine-note-textarea]');
            const vaccineNoteExtra = document.querySelector('[data-vaccine-note-extra]');
            const vaccineDateButton = document.querySelector('[data-vaccine-date]');
            const vaccineTimeButton = document.querySelector('[data-vaccine-time]');
            const vaccineDateInput = document.querySelector('[data-vaccine-date-input]');
            const vaccineTimeInput = document.querySelector('[data-vaccine-time-input]');
            const vaccineNoteInput = document.querySelector('[data-vaccine-note]');
            const ensureVaccineInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `vaccine-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendVaccinePreview = (input) => {
                if (!vaccinePreview) {
                    return;
                }
                const inputId = ensureVaccineInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = vaccineForm?.querySelector(
                            `.vaccine-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    vaccinePreview.appendChild(wrapper);
                });
            };
            const preserveVaccineInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.vaccine-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'vaccine-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureVaccineInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.vaccineImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendVaccinePreview(freshInput);
                    preserveVaccineInput(freshInput);
                });
            };
            if (vaccineInput) {
                vaccineInput.addEventListener('change', () => {
                    appendVaccinePreview(vaccineInput);
                    preserveVaccineInput(vaccineInput);
                });
            }
            if (vaccineAddNoteButton && vaccineNoteTextarea) {
                vaccineAddNoteButton.addEventListener('click', () => {
                    vaccineAddNoteButton.classList.add('d-none');
                    vaccineNoteTextarea.classList.remove('d-none');
                    const textarea = vaccineNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            if (vaccineDateButton && vaccineDateInput) {
                vaccineDateButton.addEventListener('click', () => {
                    if (vaccineDateInput.showPicker) {
                        vaccineDateInput.showPicker();
                    } else {
                        vaccineDateInput.focus();
                    }
                });
                vaccineDateInput.addEventListener('change', () => {
                    vaccineDateButton.textContent = vaccineDateInput.value || 'Today';
                });
            }
            if (vaccineTimeButton && vaccineTimeInput) {
                vaccineTimeButton.addEventListener('click', () => {
                    if (vaccineTimeInput.showPicker) {
                        vaccineTimeInput.showPicker();
                    } else {
                        vaccineTimeInput.focus();
                    }
                });
                vaccineTimeInput.addEventListener('change', () => {
                    vaccineTimeButton.textContent = formatTime(vaccineTimeInput.value);
                });
            }
            if (roomSelect && vaccineForm) {
                const vaccineRoomInput = vaccineForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (vaccineRoomInput) {
                        vaccineRoomInput.value = roomSelect.value;
                    }
                });
            }
            if (vaccineForm) {
                vaccineForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(vaccineForm);
                    try {
                        const response = await fetch(vaccineForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (vaccineModal) {
                            vaccineModal.hide();
                        }
                        vaccineForm.reset();
                        const methodInput = vaccineForm.querySelector('[data-vaccine-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        vaccineForm.action = '{{ route('vaccines.store') }}';
                        if (vaccinePreview) {
                            vaccinePreview.innerHTML = '';
                        }
                        if (vaccineRemoveInputs) {
                            vaccineRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = vaccineForm.querySelector('.vaccine-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (vaccineNoteTextarea) {
                            vaccineNoteTextarea.classList.add('d-none');
                        }
                        if (vaccineAddNoteButton) {
                            vaccineAddNoteButton.classList.remove('d-none');
                        }
                        if (vaccineNoteExtra) {
                            vaccineNoteExtra.value = '';
                        }
                        if (vaccineNoteInput) {
                            vaccineNoteInput.value = '';
                        }
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const doctorVisitForm = document.querySelector('[data-doctor-visit-form]');
            const doctorVisitInput = document.querySelector('[data-doctor-visit-images]');
            const doctorVisitPreview = document.querySelector('[data-doctor-visit-preview]');
            const doctorVisitRemoveInputs = document.querySelector('[data-doctor-visit-remove-inputs]');
            const doctorVisitDateButton = document.querySelector('[data-doctor-visit-date]');
            const doctorVisitTimeButton = document.querySelector('[data-doctor-visit-time]');
            const doctorVisitDateInput = document.querySelector('[data-doctor-visit-date-input]');
            const doctorVisitTimeInput = document.querySelector('[data-doctor-visit-time-input]');
            const doctorVisitDoctorInput = document.querySelector('[data-doctor-visit-doctor]');
            const doctorVisitNotesInput = document.querySelector('[data-doctor-visit-notes]');
            const ensureDoctorVisitInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `doctor-visit-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendDoctorVisitPreview = (input) => {
                if (!doctorVisitPreview) {
                    return;
                }
                const inputId = ensureDoctorVisitInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = doctorVisitForm?.querySelector(
                            `.doctor-visit-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    doctorVisitPreview.appendChild(wrapper);
                });
            };
            const preserveDoctorVisitInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.doctor-visit-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'doctor-visit-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureDoctorVisitInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.doctorVisitImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendDoctorVisitPreview(freshInput);
                    preserveDoctorVisitInput(freshInput);
                });
            };
            if (doctorVisitInput) {
                doctorVisitInput.addEventListener('change', () => {
                    appendDoctorVisitPreview(doctorVisitInput);
                    preserveDoctorVisitInput(doctorVisitInput);
                });
            }
            if (doctorVisitDateButton && doctorVisitDateInput) {
                doctorVisitDateButton.addEventListener('click', () => {
                    if (doctorVisitDateInput.showPicker) {
                        doctorVisitDateInput.showPicker();
                    } else {
                        doctorVisitDateInput.focus();
                    }
                });
                doctorVisitDateInput.addEventListener('change', () => {
                    doctorVisitDateButton.textContent = doctorVisitDateInput.value || 'Today';
                });
            }
            if (doctorVisitTimeButton && doctorVisitTimeInput) {
                doctorVisitTimeButton.addEventListener('click', () => {
                    if (doctorVisitTimeInput.showPicker) {
                        doctorVisitTimeInput.showPicker();
                    } else {
                        doctorVisitTimeInput.focus();
                    }
                });
                doctorVisitTimeInput.addEventListener('change', () => {
                    doctorVisitTimeButton.textContent = formatTime(doctorVisitTimeInput.value);
                });
            }
            if (roomSelect && doctorVisitForm) {
                const doctorVisitRoomInput = doctorVisitForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (doctorVisitRoomInput) {
                        doctorVisitRoomInput.value = roomSelect.value;
                    }
                });
            }
            if (doctorVisitForm) {
                doctorVisitForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(doctorVisitForm);
                    try {
                        const response = await fetch(doctorVisitForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (doctorVisitModal) {
                            doctorVisitModal.hide();
                        }
                        doctorVisitForm.reset();
                        const methodInput = doctorVisitForm.querySelector('[data-doctor-visit-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        doctorVisitForm.action = '{{ route('doctor-visits.store') }}';
                        if (doctorVisitPreview) {
                            doctorVisitPreview.innerHTML = '';
                        }
                        if (doctorVisitRemoveInputs) {
                            doctorVisitRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = doctorVisitForm.querySelector('.doctor-visit-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (doctorVisitDoctorInput) {
                            doctorVisitDoctorInput.value = '';
                        }
                        if (doctorVisitNotesInput) {
                            doctorVisitNotesInput.value = '';
                        }
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const heightForm = document.querySelector('[data-height-form]');
            const heightInput = document.querySelector('[data-height-images]');
            const heightPreview = document.querySelector('[data-height-preview]');
            const heightRemoveInputs = document.querySelector('[data-height-remove-inputs]');
            const heightDateButton = document.querySelector('[data-height-date]');
            const heightTimeButton = document.querySelector('[data-height-time]');
            const heightDateInput = document.querySelector('[data-height-date-input]');
            const heightTimeInput = document.querySelector('[data-height-time-input]');
            const heightUnitInputs = document.querySelectorAll('input[name="height_unit"]');
            const heightMainSelect = document.querySelector('[data-height-main]');
            const heightMidSelect = document.querySelector('[data-height-mid]');
            const heightDecimalSelect = document.querySelector('[data-height-decimal]');
            const heightValueInput = document.querySelector('[data-height-value]');
            const heightNoteInput = document.querySelector('[data-height-note]');
            const heightEditButton = document.querySelector('[data-height-edit]');
            const heightAddNoteButton = document.querySelector('[data-height-add-note]');
            const heightNoteTextarea = document.querySelector('[data-height-note-textarea]');
            const heightNoteExtra = document.querySelector('[data-height-note-extra]');
            const heightMainLabel = document.querySelector('[data-height-main-label]');
            const heightMidLabel = document.querySelector('[data-height-mid-label]');
            const heightDecimalLabel = document.querySelector('[data-height-decimal-label]');
            const ensureHeightInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `height-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendHeightPreview = (input) => {
                if (!heightPreview) {
                    return;
                }
                const inputId = ensureHeightInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = heightForm?.querySelector(
                            `.height-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    heightPreview.appendChild(wrapper);
                });
            };
            const preserveHeightInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.height-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'height-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureHeightInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.heightImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendHeightPreview(freshInput);
                    preserveHeightInput(freshInput);
                });
            };
            if (heightInput) {
                heightInput.addEventListener('change', () => {
                    appendHeightPreview(heightInput);
                    preserveHeightInput(heightInput);
                });
            }
            if (heightDateButton && heightDateInput) {
                heightDateButton.addEventListener('click', () => {
                    if (heightDateInput.showPicker) {
                        heightDateInput.showPicker();
                    } else {
                        heightDateInput.focus();
                    }
                });
                heightDateInput.addEventListener('change', () => {
                    heightDateButton.textContent = heightDateInput.value || 'Today';
                });
            }
            if (heightTimeButton && heightTimeInput) {
                heightTimeButton.addEventListener('click', () => {
                    if (heightTimeInput.showPicker) {
                        heightTimeInput.showPicker();
                    } else {
                        heightTimeInput.focus();
                    }
                });
                heightTimeInput.addEventListener('change', () => {
                    heightTimeButton.textContent = formatTime(heightTimeInput.value);
                });
            }
            const buildHeightOptions = (select, min, max) => {
                if (!select) {
                    return;
                }
                select.innerHTML = '';
                for (let i = min; i <= max; i += 1) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = i;
                    select.appendChild(option);
                }
            };
            const getHeightUnit = () => {
                return document.querySelector('input[name="height_unit"]:checked')?.value || 'ft/in';
            };
            const updateHeightLabels = (unit) => {
                if (heightMainLabel) {
                    heightMainLabel.textContent = unit === 'cm' ? 'cm' : unit === 'inch' ? 'inch' : 'ft';
                }
                if (heightMidLabel) {
                    heightMidLabel.textContent = unit === 'cm' ? 'cm' : unit === 'inch' ? 'inch' : 'in';
                }
                if (heightDecimalLabel) {
                    heightDecimalLabel.textContent = unit === 'cm' ? 'cm' : 'inch';
                }
            };
            const updateHeightValue = () => {
                if (!heightMainSelect || !heightMidSelect || !heightDecimalSelect || !heightValueInput) {
                    return;
                }
                const unit = getHeightUnit();
                const main = heightMainSelect.value;
                const mid = heightMidSelect.value;
                const decimal = heightDecimalSelect.value;
                let value = '';

                if (unit === 'ft/in') {
                    value = `${main} ft ${mid}.${decimal} in`;
                } else if (unit === 'inch') {
                    value = `${main}.${mid}${decimal} in`;
                } else {
                    value = `${main}.${mid}${decimal} cm`;
                }
                heightValueInput.value = value;

                if (heightNoteInput && heightNoteInput.hasAttribute('readonly')) {
                    const selectedChildren = document.querySelectorAll(
                        'input[name="height_children[]"]:checked');

                    if (selectedChildren.length === 0) {
                        heightNoteInput.value = `No child selected - height: ${value}`;
                    } else if (selectedChildren.length === 1) {
                        const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                                '.message-child-name')
                            ?.textContent?.trim() || 'Child';
                        heightNoteInput.value = `${nameValue} height: ${value}`;
                    } else {
                        const names = Array.from(selectedChildren).map(child =>
                            child.closest('.message-child')?.querySelector('.message-child-name')
                            ?.textContent?.trim() || 'Child'
                        ).join(', ');
                        heightNoteInput.value = `${names} height: ${value}`;
                    }
                }
            };
            const resetHeightUnits = () => {
                const unit = getHeightUnit();
                if (unit === 'ft/in') {
                    buildHeightOptions(heightMainSelect, 0, 8);
                    buildHeightOptions(heightMidSelect, 0, 11);
                    buildHeightOptions(heightDecimalSelect, 0, 9);
                } else if (unit === 'inch') {
                    buildHeightOptions(heightMainSelect, 0, 80);
                    buildHeightOptions(heightMidSelect, 0, 9);
                    buildHeightOptions(heightDecimalSelect, 0, 9);
                } else {
                    buildHeightOptions(heightMainSelect, 0, 200);
                    buildHeightOptions(heightMidSelect, 0, 9);
                    buildHeightOptions(heightDecimalSelect, 0, 9);
                }
                updateHeightLabels(unit);
                if (heightMainSelect) {
                    heightMainSelect.value = '0';
                }
                if (heightMidSelect) {
                    heightMidSelect.value = '0';
                }
                if (heightDecimalSelect) {
                    heightDecimalSelect.value = '0';
                }
                updateHeightValue();
            };
            if (heightUnitInputs.length) {
                heightUnitInputs.forEach((input) => {
                    input.addEventListener('change', () => {
                        resetHeightUnits();
                    });
                });
            }
            if (heightForm) {
                heightForm.querySelectorAll('input[name="height_children[]"]').forEach((input) => {
                    input.addEventListener('change', updateHeightValue);
                });
            }
            if (heightMainSelect) {
                heightMainSelect.addEventListener('change', updateHeightValue);
            }
            if (heightMidSelect) {
                heightMidSelect.addEventListener('change', updateHeightValue);
            }
            if (heightDecimalSelect) {
                heightDecimalSelect.addEventListener('change', updateHeightValue);
            }
            if (heightEditButton && heightNoteInput) {
                heightEditButton.addEventListener('click', () => {
                    const isReadonly = heightNoteInput.hasAttribute('readonly');
                    if (isReadonly) {
                        heightNoteInput.removeAttribute('readonly');
                        heightNoteInput.focus();
                    } else {
                        heightNoteInput.setAttribute('readonly', 'readonly');
                        updateHeightValue();
                    }
                });
            }
            if (heightForm) {
                resetHeightUnits();
            }
            if (heightAddNoteButton && heightNoteTextarea) {
                heightAddNoteButton.addEventListener('click', () => {
                    heightAddNoteButton.classList.add('d-none');
                    heightNoteTextarea.classList.remove('d-none');
                    const textarea = heightNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            if (roomSelect && heightForm) {
                const heightRoomInput = heightForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (heightRoomInput) {
                        heightRoomInput.value = roomSelect.value;
                    }
                });
            }
            if (heightForm) {
                heightForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    updateHeightValue();
                    const formData = new FormData(heightForm);
                    try {
                        const response = await fetch(heightForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (heightModal) {
                            heightModal.hide();
                        }
                        heightForm.reset();
                        const methodInput = heightForm.querySelector('[data-height-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        heightForm.action = '{{ route('heights.store') }}';
                        if (heightPreview) {
                            heightPreview.innerHTML = '';
                        }
                        if (heightRemoveInputs) {
                            heightRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = heightForm.querySelector('.height-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (heightNoteTextarea) {
                            heightNoteTextarea.classList.add('d-none');
                        }
                        if (heightAddNoteButton) {
                            heightAddNoteButton.classList.remove('d-none');
                        }
                        if (heightNoteExtra) {
                            heightNoteExtra.value = '';
                        }
                        if (heightNoteInput) {
                            heightNoteInput.setAttribute('readonly', 'readonly');
                        }
                        resetHeightUnits();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const weightForm = document.querySelector('[data-weight-form]');
            const weightInput = document.querySelector('[data-weight-images]');
            const weightPreview = document.querySelector('[data-weight-preview]');
            const weightRemoveInputs = document.querySelector('[data-weight-remove-inputs]');
            const weightDateButton = document.querySelector('[data-weight-date]');
            const weightTimeButton = document.querySelector('[data-weight-time]');
            const weightDateInput = document.querySelector('[data-weight-date-input]');
            const weightTimeInput = document.querySelector('[data-weight-time-input]');
            const weightUnitInputs = document.querySelectorAll('input[name="weight_unit"]');
            const weightMainSelect = document.querySelector('[data-weight-main]');
            const weightMidSelect = document.querySelector('[data-weight-mid]');
            const weightDecimalSelect = document.querySelector('[data-weight-decimal]');
            const weightValueInput = document.querySelector('[data-weight-value]');
            const weightNoteInput = document.querySelector('[data-weight-note]');
            const weightEditButton = document.querySelector('[data-weight-edit]');
            const weightAddNoteButton = document.querySelector('[data-weight-add-note]');
            const weightNoteTextarea = document.querySelector('[data-weight-note-textarea]');
            const weightNoteExtra = document.querySelector('[data-weight-note-extra]');
            const weightMainLabel = document.querySelector('[data-weight-main-label]');
            const weightMidLabel = document.querySelector('[data-weight-mid-label]');
            const weightDecimalLabel = document.querySelector('[data-weight-decimal-label]');
            const ensureWeightInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `weight-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendWeightPreview = (input) => {
                if (!weightPreview) {
                    return;
                }
                const inputId = ensureWeightInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = weightForm?.querySelector(
                            `.weight-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    weightPreview.appendChild(wrapper);
                });
            };
            const preserveWeightInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.weight-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'weight-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureWeightInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.weightImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendWeightPreview(freshInput);
                    preserveWeightInput(freshInput);
                });
            };
            if (weightInput) {
                weightInput.addEventListener('change', () => {
                    appendWeightPreview(weightInput);
                    preserveWeightInput(weightInput);
                });
            }
            if (weightDateButton && weightDateInput) {
                weightDateButton.addEventListener('click', () => {
                    if (weightDateInput.showPicker) {
                        weightDateInput.showPicker();
                    } else {
                        weightDateInput.focus();
                    }
                });
                weightDateInput.addEventListener('change', () => {
                    weightDateButton.textContent = weightDateInput.value || 'Today';
                });
            }
            if (weightTimeButton && weightTimeInput) {
                weightTimeButton.addEventListener('click', () => {
                    if (weightTimeInput.showPicker) {
                        weightTimeInput.showPicker();
                    } else {
                        weightTimeInput.focus();
                    }
                });
                weightTimeInput.addEventListener('change', () => {
                    weightTimeButton.textContent = formatTime(weightTimeInput.value);
                });
            }
            const buildWeightOptions = (select, min, max) => {
                if (!select) {
                    return;
                }
                select.innerHTML = '';
                for (let i = min; i <= max; i += 1) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = i;
                    select.appendChild(option);
                }
            };
            const getWeightUnit = () => {
                return document.querySelector('input[name="weight_unit"]:checked')?.value || 'lbs';
            };
            const updateWeightLabels = (unit) => {
                if (weightMainLabel) {
                    weightMainLabel.textContent = unit === 'kg' ? 'kg' : 'lbs';
                }
                if (weightMidLabel) {
                    weightMidLabel.textContent = unit === 'lbs/oz' ? 'oz' : unit === 'kg' ? 'kg' : 'lbs';
                }
                if (weightDecimalLabel) {
                    weightDecimalLabel.textContent = unit === 'kg' ? 'kg' : 'lbs';
                }
                const showDecimal = unit !== 'lbs/oz';
                if (weightDecimalSelect) {
                    weightDecimalSelect.classList.toggle('d-none', !showDecimal);
                }
                if (weightDecimalLabel) {
                    weightDecimalLabel.classList.toggle('d-none', !showDecimal);
                }
            };
            const updateWeightValue = () => {
                if (!weightMainSelect || !weightMidSelect || !weightDecimalSelect || !weightValueInput) {
                    return;
                }
                const unit = getWeightUnit();
                const main = weightMainSelect.value;
                const mid = weightMidSelect.value;
                const decimal = weightDecimalSelect.value;
                let value = '';

                if (unit === 'lbs/oz') {
                    value = `${main} lbs ${mid} oz`;
                } else if (unit === 'kg') {
                    value = `${main}.${mid}${decimal} kg`;
                } else {
                    value = `${main}.${mid}${decimal} lbs`;
                }
                weightValueInput.value = value;

                if (weightNoteInput && weightNoteInput.hasAttribute('readonly')) {
                    const selectedChildren = document.querySelectorAll(
                        'input[name="weight_children[]"]:checked');

                    if (selectedChildren.length === 0) {
                        weightNoteInput.value = `No child selected - weight: ${value}`;
                    } else if (selectedChildren.length === 1) {
                        const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                                '.message-child-name')
                            ?.textContent?.trim() || 'Child';
                        weightNoteInput.value = `${nameValue} weight: ${value}`;
                    } else {
                        const names = Array.from(selectedChildren).map(child =>
                            child.closest('.message-child')?.querySelector('.message-child-name')
                            ?.textContent?.trim() || 'Child'
                        ).join(', ');
                        weightNoteInput.value = `${names} weight: ${value}`;
                    }
                }
            };
            const resetWeightUnits = () => {
                const unit = getWeightUnit();
                if (unit === 'lbs/oz') {
                    buildWeightOptions(weightMainSelect, 0, 199);
                    buildWeightOptions(weightMidSelect, 0, 15);
                    buildWeightOptions(weightDecimalSelect, 0, 0);
                } else if (unit === 'kg') {
                    buildWeightOptions(weightMainSelect, 0, 99);
                    buildWeightOptions(weightMidSelect, 0, 9);
                    buildWeightOptions(weightDecimalSelect, 0, 9);
                } else {
                    buildWeightOptions(weightMainSelect, 0, 200);
                    buildWeightOptions(weightMidSelect, 0, 9);
                    buildWeightOptions(weightDecimalSelect, 0, 9);
                }
                updateWeightLabels(unit);
                if (weightMainSelect) {
                    weightMainSelect.value = '0';
                }
                if (weightMidSelect) {
                    weightMidSelect.value = '0';
                }
                if (weightDecimalSelect) {
                    weightDecimalSelect.value = '0';
                }
                updateWeightValue();
            };
            if (weightUnitInputs.length) {
                weightUnitInputs.forEach((input) => {
                    input.addEventListener('change', () => {
                        resetWeightUnits();
                    });
                });
            }
            if (weightForm) {
                weightForm.querySelectorAll('input[name="weight_children[]"]').forEach((input) => {
                    input.addEventListener('change', updateWeightValue);
                });
            }
            if (weightMainSelect) {
                weightMainSelect.addEventListener('change', updateWeightValue);
            }
            if (weightMidSelect) {
                weightMidSelect.addEventListener('change', updateWeightValue);
            }
            if (weightDecimalSelect) {
                weightDecimalSelect.addEventListener('change', updateWeightValue);
            }
            if (weightEditButton && weightNoteInput) {
                weightEditButton.addEventListener('click', () => {
                    const isReadonly = weightNoteInput.hasAttribute('readonly');
                    if (isReadonly) {
                        weightNoteInput.removeAttribute('readonly');
                        weightNoteInput.focus();
                    } else {
                        weightNoteInput.setAttribute('readonly', 'readonly');
                        updateWeightValue();
                    }
                });
            }
            if (weightAddNoteButton && weightNoteTextarea) {
                weightAddNoteButton.addEventListener('click', () => {
                    weightAddNoteButton.classList.add('d-none');
                    weightNoteTextarea.classList.remove('d-none');
                    const textarea = weightNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            if (roomSelect && weightForm) {
                const weightRoomInput = weightForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (weightRoomInput) {
                        weightRoomInput.value = roomSelect.value;
                    }
                });
            }
            if (weightForm) {
                weightForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    updateWeightValue();
                    const formData = new FormData(weightForm);
                    try {
                        const response = await fetch(weightForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (weightModal) {
                            weightModal.hide();
                        }
                        weightForm.reset();
                        const methodInput = weightForm.querySelector('[data-weight-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        weightForm.action = '{{ route('weights.store') }}';
                        if (weightPreview) {
                            weightPreview.innerHTML = '';
                        }
                        if (weightRemoveInputs) {
                            weightRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = weightForm.querySelector('.weight-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (weightNoteTextarea) {
                            weightNoteTextarea.classList.add('d-none');
                        }
                        if (weightAddNoteButton) {
                            weightAddNoteButton.classList.remove('d-none');
                        }
                        if (weightNoteExtra) {
                            weightNoteExtra.value = '';
                        }
                        if (weightNoteInput) {
                            weightNoteInput.setAttribute('readonly', 'readonly');
                        }
                        resetWeightUnits();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const headSizeForm = document.querySelector('[data-head-size-form]');
            const headSizeInput = document.querySelector('[data-head-size-images]');
            const headSizePreview = document.querySelector('[data-head-size-preview]');
            const headSizeRemoveInputs = document.querySelector('[data-head-size-remove-inputs]');
            const headSizeDateButton = document.querySelector('[data-head-size-date]');
            const headSizeTimeButton = document.querySelector('[data-head-size-time]');
            const headSizeDateInput = document.querySelector('[data-head-size-date-input]');
            const headSizeTimeInput = document.querySelector('[data-head-size-time-input]');
            const headSizeUnitInputs = document.querySelectorAll('input[name="head_size_unit"]');
            const headSizeMainSelect = document.querySelector('[data-head-size-main]');
            const headSizeMidSelect = document.querySelector('[data-head-size-mid]');
            const headSizeDecimalSelect = document.querySelector('[data-head-size-decimal]');
            const headSizeValueInput = document.querySelector('[data-head-size-value]');
            const headSizeNoteInput = document.querySelector('[data-head-size-note]');
            const headSizeEditButton = document.querySelector('[data-head-size-edit]');
            const headSizeAddNoteButton = document.querySelector('[data-head-size-add-note]');
            const headSizeNoteTextarea = document.querySelector('[data-head-size-note-textarea]');
            const headSizeNoteExtra = document.querySelector('[data-head-size-note-extra]');
            const headSizeMainLabel = document.querySelector('[data-head-size-main-label]');
            const headSizeDecimalLabel = document.querySelector('[data-head-size-decimal-label]');
            const ensureHeadSizeInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `head-size-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendHeadSizePreview = (input) => {
                if (!headSizePreview) {
                    return;
                }
                const inputId = ensureHeadSizeInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = headSizeForm?.querySelector(
                            `.head-size-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    headSizePreview.appendChild(wrapper);
                });
            };
            const preserveHeadSizeInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.head-size-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'head-size-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureHeadSizeInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.headSizeImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendHeadSizePreview(freshInput);
                    preserveHeadSizeInput(freshInput);
                });
            };
            if (headSizeInput) {
                headSizeInput.addEventListener('change', () => {
                    appendHeadSizePreview(headSizeInput);
                    preserveHeadSizeInput(headSizeInput);
                });
            }
            if (headSizeDateButton && headSizeDateInput) {
                headSizeDateButton.addEventListener('click', () => {
                    if (headSizeDateInput.showPicker) {
                        headSizeDateInput.showPicker();
                    } else {
                        headSizeDateInput.focus();
                    }
                });
                headSizeDateInput.addEventListener('change', () => {
                    headSizeDateButton.textContent = headSizeDateInput.value || 'Today';
                });
            }
            if (headSizeTimeButton && headSizeTimeInput) {
                headSizeTimeButton.addEventListener('click', () => {
                    if (headSizeTimeInput.showPicker) {
                        headSizeTimeInput.showPicker();
                    } else {
                        headSizeTimeInput.focus();
                    }
                });
                headSizeTimeInput.addEventListener('change', () => {
                    headSizeTimeButton.textContent = formatTime(headSizeTimeInput.value);
                });
            }
            const buildHeadSizeOptions = (select, min, max) => {
                if (!select) {
                    return;
                }
                select.innerHTML = '';
                for (let i = min; i <= max; i += 1) {
                    const option = document.createElement('option');
                    option.value = i;
                    option.textContent = i;
                    select.appendChild(option);
                }
            };
            const getHeadSizeUnit = () => {
                return document.querySelector('input[name="head_size_unit"]:checked')?.value || 'inch';
            };
            const updateHeadSizeLabels = (unit) => {
                if (headSizeMainLabel) {
                    headSizeMainLabel.textContent = unit === 'cm' ? 'cm' : 'inch';
                }
                if (headSizeDecimalLabel) {
                    headSizeDecimalLabel.textContent = unit === 'cm' ? 'cm' : 'inch';
                }
            };
            const updateHeadSizeValue = () => {
                if (!headSizeMainSelect || !headSizeMidSelect || !headSizeDecimalSelect || !
                    headSizeValueInput) {
                    return;
                }
                const unit = getHeadSizeUnit();
                const main = headSizeMainSelect.value;
                const mid = headSizeMidSelect.value;
                const decimal = headSizeDecimalSelect.value;
                const value = `${main}.${mid}${decimal} ${unit}`;
                headSizeValueInput.value = value;

                if (headSizeNoteInput && headSizeNoteInput.hasAttribute('readonly')) {
                    const selectedChildren = document.querySelectorAll(
                        'input[name="head_size_children[]"]:checked');

                    if (selectedChildren.length === 0) {
                        headSizeNoteInput.value = `No child selected - head size: ${value}`;
                    } else if (selectedChildren.length === 1) {
                        const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                                '.message-child-name')
                            ?.textContent?.trim() || 'Child';
                        headSizeNoteInput.value = `${nameValue} head size: ${value}`;
                    } else {
                        const names = Array.from(selectedChildren).map(child =>
                            child.closest('.message-child')?.querySelector('.message-child-name')
                            ?.textContent?.trim() || 'Child'
                        ).join(', ');
                        headSizeNoteInput.value = `${names} head size: ${value}`;
                    }
                }
            };
            const resetHeadSizeUnits = () => {
                const unit = getHeadSizeUnit();
                if (unit === 'cm') {
                    buildHeadSizeOptions(headSizeMainSelect, 0, 59);
                } else {
                    buildHeadSizeOptions(headSizeMainSelect, 0, 25);
                }
                buildHeadSizeOptions(headSizeMidSelect, 0, 9);
                buildHeadSizeOptions(headSizeDecimalSelect, 0, 9);
                updateHeadSizeLabels(unit);
                if (headSizeMainSelect) {
                    headSizeMainSelect.value = '0';
                }
                if (headSizeMidSelect) {
                    headSizeMidSelect.value = '0';
                }
                if (headSizeDecimalSelect) {
                    headSizeDecimalSelect.value = '0';
                }
                updateHeadSizeValue();
            };
            if (headSizeUnitInputs.length) {
                headSizeUnitInputs.forEach((input) => {
                    input.addEventListener('change', () => {
                        resetHeadSizeUnits();
                    });
                });
            }
            if (headSizeForm) {
                headSizeForm.querySelectorAll('input[name="head_size_children[]"]').forEach((input) => {
                    input.addEventListener('change', updateHeadSizeValue);
                });
            }
            if (headSizeMainSelect) {
                headSizeMainSelect.addEventListener('change', updateHeadSizeValue);
            }
            if (headSizeMidSelect) {
                headSizeMidSelect.addEventListener('change', updateHeadSizeValue);
            }
            if (headSizeDecimalSelect) {
                headSizeDecimalSelect.addEventListener('change', updateHeadSizeValue);
            }
            if (headSizeEditButton && headSizeNoteInput) {
                headSizeEditButton.addEventListener('click', () => {
                    const isReadonly = headSizeNoteInput.hasAttribute('readonly');
                    if (isReadonly) {
                        headSizeNoteInput.removeAttribute('readonly');
                        headSizeNoteInput.focus();
                    } else {
                        headSizeNoteInput.setAttribute('readonly', 'readonly');
                        updateHeadSizeValue();
                    }
                });
            }
            if (headSizeAddNoteButton && headSizeNoteTextarea) {
                headSizeAddNoteButton.addEventListener('click', () => {
                    headSizeAddNoteButton.classList.add('d-none');
                    headSizeNoteTextarea.classList.remove('d-none');
                    const textarea = headSizeNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            if (roomSelect && headSizeForm) {
                const headSizeRoomInput = headSizeForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (headSizeRoomInput) {
                        headSizeRoomInput.value = roomSelect.value;
                    }
                });
            }
            if (headSizeForm) {
                resetHeadSizeUnits();
                headSizeForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    updateHeadSizeValue();
                    const formData = new FormData(headSizeForm);
                    try {
                        const response = await fetch(headSizeForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (headSizeModal) {
                            headSizeModal.hide();
                        }
                        headSizeForm.reset();
                        const methodInput = headSizeForm.querySelector('[data-head-size-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        headSizeForm.action = '{{ route('head-sizes.store') }}';
                        if (headSizePreview) {
                            headSizePreview.innerHTML = '';
                        }
                        if (headSizeRemoveInputs) {
                            headSizeRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = headSizeForm.querySelector('.head-size-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (headSizeNoteTextarea) {
                            headSizeNoteTextarea.classList.add('d-none');
                        }
                        if (headSizeAddNoteButton) {
                            headSizeAddNoteButton.classList.remove('d-none');
                        }
                        if (headSizeNoteExtra) {
                            headSizeNoteExtra.value = '';
                        }
                        if (headSizeNoteInput) {
                            headSizeNoteInput.setAttribute('readonly', 'readonly');
                        }
                        resetHeadSizeUnits();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const teethingMap = document.querySelector('[data-teething-map]');
            const teethingMapPanel = document.querySelector('[data-teething-map-panel]');
            const teethingDetail = document.querySelector('[data-teething-detail]');
            const teethingName = document.querySelector('[data-teething-name]');
            const teethingDateButton = document.querySelector('[data-teething-date]');
            const teethingTimeButton = document.querySelector('[data-teething-time]');
            const teethingDateInput = document.querySelector('[data-teething-date-input]');
            const teethingTimeInput = document.querySelector('[data-teething-time-input]');
            const teethingSelectedDate = document.querySelector('[data-teething-selected-date]');
            const teethingBackButtons = Array.from(document.querySelectorAll('[data-teething-back]'));
            const teethingDetailOnlyActions = Array.from(document.querySelectorAll('[data-teething-detail-only]'));
            const teethingForm = document.querySelector('[data-teething-form]');
            const teethingMethodInput = document.querySelector('[data-teething-method]');
            const teethingInput = document.querySelector('[data-teething-images]');
            const teethingPreview = document.querySelector('[data-teething-preview]');
            const teethingRemoveInputs = document.querySelector('[data-teething-remove-inputs]');
            const teethingChildrenWrap = document.querySelector('[data-teething-children]');
            const teethingToothKeyInput = document.querySelector('[data-teething-tooth-key]');
            const teethingToothLabelInput = document.querySelector('[data-teething-tooth-label]');
            const teethingNoteExtra = document.querySelector('[data-teething-note-extra]');
            if (roomSelect && teethingForm) {
                const teethingRoomInput = teethingForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (teethingRoomInput) {
                        teethingRoomInput.value = roomSelect.value;
                    }
                });
            }

            const setTeethingDetailMode = (showDetail) => {
                if (teethingMapPanel) {
                    teethingMapPanel.classList.toggle('d-none', showDetail);
                }
                if (teethingDetail) {
                    teethingDetail.classList.toggle('d-none', !showDetail);
                }
                teethingDetailOnlyActions.forEach((element) => {
                    element.classList.toggle('d-none', !showDetail);
                });
            };

            const ensureTeethingInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `teething-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendTeethingPreview = (input) => {
                if (!teethingPreview) {
                    return;
                }
                const inputId = ensureTeethingInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = teethingForm?.querySelector(
                            `.teething-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    teethingPreview.appendChild(wrapper);
                });
            };
            const preserveTeethingInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.teething-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'teething-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureTeethingInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.teethingImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendTeethingPreview(freshInput);
                    preserveTeethingInput(freshInput);
                });
            };

            if (teethingInput && teethingPreview) {
                teethingInput.addEventListener('change', () => {
                    appendTeethingPreview(teethingInput);
                    preserveTeethingInput(teethingInput);
                });
            }

            const formatTeethingLabel = (id) => {
                if (!id) {
                    return 'Tooth';
                }
                const parts = id.split('_');
                if (parts.length < 3) {
                    return 'Tooth';
                }
                const position = parts[0];
                const side = parts[1];
                const type = parts.slice(2).join('_');
                const typeMap = {
                    central_incisor: 'Central Incisor',
                    lateral_incisor: 'Lateral Incisor',
                    canine: 'Canine',
                    first_molar: 'First Molar',
                    second_molar: 'Second Molar',
                };
                const posLabel = position === 'upper' ? 'Upper' : 'Lower';
                const sideLabel = side === 'left' ? 'Left' : 'Right';
                const typeLabel = typeMap[type] || 'Tooth';
                return `${posLabel} ${typeLabel} (${sideLabel})`;
            };

            const formatDateDisplay = (value) => {
                if (!value) {
                    return '';
                }
                const [year, month, day] = value.split('-').map(Number);
                if (!year || !month || !day) {
                    return value;
                }
                const date = new Date(year, month - 1, day);
                return date.toLocaleDateString('en-GB', { weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric' });
            };

            const formatShortDate = (value) => {
                if (!value) {
                    return '';
                }
                const [year, month, day] = value.split('-').map(Number);
                if (!year || !month || !day) {
                    return value;
                }
                const date = new Date(year, month - 1, day);
                // Section 5: dates as 16/11/2026.
                return date.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' });
            };

            const ensureTeethingDateTime = () => {
                const nowParts = getNurseryDateTimeParts();
                if (teethingDateInput && !teethingDateInput.value) {
                    teethingDateInput.value = nowParts.date;
                }
                if (teethingTimeInput && !teethingTimeInput.value) {
                    teethingTimeInput.value = nowParts.time;
                }
                if (teethingDateButton && teethingDateInput) {
                    teethingDateButton.textContent = formatDateDisplay(teethingDateInput.value) || 'Today';
                }
                if (teethingSelectedDate && teethingDateInput) {
                    teethingSelectedDate.textContent = formatShortDate(teethingDateInput.value) || '';
                }
                if (teethingTimeButton && teethingTimeInput) {
                    teethingTimeButton.textContent = formatTime(teethingTimeInput.value);
                }
            };

            if (teethingMap && teethingDetail) {
                teethingMap.addEventListener('click', (event) => {
                    const tooth = event.target.closest('g.teeth');
                    if (!tooth) {
                        return;
                    }
                    const toothId = tooth.getAttribute('id');
                    const label = formatTeethingLabel(toothId);
                    if (teethingName) {
                        teethingName.textContent = label;
                    }
                    if (teethingToothKeyInput) {
                        teethingToothKeyInput.value = toothId || '';
                    }
                    if (teethingToothLabelInput) {
                        teethingToothLabelInput.value = label;
                    }
                    ensureTeethingDateTime();
                    setTeethingDetailMode(true);
                });
            }
            if (teethingBackButtons.length) {
                teethingBackButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        setTeethingDetailMode(false);
                    });
                });
            }
            if (teethingDateButton && teethingDateInput) {
                teethingDateButton.addEventListener('click', () => {
                    if (teethingDateInput.showPicker) {
                        teethingDateInput.showPicker();
                    } else {
                        teethingDateInput.focus();
                    }
                });
                teethingDateInput.addEventListener('change', () => {
                    ensureTeethingDateTime();
                });
            }
            if (teethingTimeButton && teethingTimeInput) {
                teethingTimeButton.addEventListener('click', () => {
                    if (teethingTimeInput.showPicker) {
                        teethingTimeInput.showPicker();
                    } else {
                        teethingTimeInput.focus();
                    }
                });
                teethingTimeInput.addEventListener('change', () => {
                    ensureTeethingDateTime();
                });
            }
            const teethingAddNoteButton = document.querySelector('[data-teething-add-note]');
            const teethingNoteTextarea = document.querySelector('[data-teething-note-textarea]');
            if (teethingAddNoteButton && teethingNoteTextarea) {
                teethingAddNoteButton.addEventListener('click', () => {
                    teethingAddNoteButton.classList.add('d-none');
                    teethingNoteTextarea.classList.remove('d-none');
                    const textarea = teethingNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }
            if (teethingForm) {
                teethingForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(teethingForm);
                    try {
                        const response = await fetch(teethingForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (teethingModal) {
                            teethingModal.hide();
                        }
                        teethingForm.reset();
                        if (teethingMethodInput) {
                            teethingMethodInput.value = 'POST';
                        }
                        teethingForm.action = '{{ route('teethings.store') }}';
                        if (teethingPreview) {
                            teethingPreview.innerHTML = '';
                        }
                        if (teethingRemoveInputs) {
                            teethingRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = teethingForm.querySelector('.teething-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (teethingNoteTextarea) {
                            teethingNoteTextarea.classList.add('d-none');
                        }
                        if (teethingAddNoteButton) {
                            teethingAddNoteButton.classList.remove('d-none');
                        }
                        if (teethingNoteExtra) {
                            teethingNoteExtra.value = '';
                        }
                        setTeethingDetailMode(false);
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const moodForm = document.querySelector('[data-mood-form]');
            const moodMethodInput = document.querySelector('[data-mood-method]');
            const moodDateButton = document.querySelector('[data-mood-date]');
            const moodTimeButton = document.querySelector('[data-mood-time]');
            const moodDateInput = document.querySelector('[data-mood-date-input]');
            const moodTimeInput = document.querySelector('[data-mood-time-input]');
            const moodHours = document.querySelector('[data-mood-hours]');
            const moodMinutes = document.querySelector('[data-mood-minutes]');
            const moodHoursHidden = document.querySelector('[data-mood-hours-input]');
            const moodMinutesHidden = document.querySelector('[data-mood-minutes-input]');
            const moodNoteInput = document.querySelector('[data-mood-note]');
            const moodAddNoteButton = document.querySelector('[data-mood-add-note]');
            const moodNoteTextarea = document.querySelector('[data-mood-note-textarea]');
            const moodNoteExtra = document.querySelector('[data-mood-note-extra]');
            const moodInput = document.querySelector('[data-mood-images]');
            const moodPreview = document.querySelector('[data-mood-preview]');
            const moodRemoveInputs = document.querySelector('[data-mood-remove-inputs]');

            const syncMoodDuration = () => {
                if (!moodHoursHidden || !moodMinutesHidden) {
                    return;
                }
                moodHoursHidden.value = moodHours?.value || 0;
                moodMinutesHidden.value = moodMinutes?.value || 0;
            };

            const resolveMoodNameValue = () => {
                // Matches other modals: if exactly 1 child selected, use their name; otherwise use "<name>".
                const selected = Array.from(document.querySelectorAll(
                    '#moodModal input[name="mood_children[]"]:checked'));
                if (selected.length === 1) {
                    const label = selected[0].closest('.message-child');
                    const nameFromList = label?.querySelector('.message-child-name')?.textContent?.trim();
                    if (nameFromList) {
                        return nameFromList;
                    }
                    const singleCardName = document.querySelector('#moodModal .teething-child-name')
                        ?.textContent?.trim();
                    if (singleCardName) {
                        return singleCardName;
                    }
                }
                // Hidden input (single child card) or multi-select fallback.
                return '<name>';
            };

            const buildMoodNote = () => {
                if (!moodNoteInput) return;

                const selectedChildren = document.querySelectorAll(
                    '#moodModal input[name="mood_children[]"]:checked');
                const checked = document.querySelector('input[name="mood_type"]:checked');
                const labelText = checked?.closest('label')?.querySelector('.form-check-label')?.textContent
                    ?.trim() || 'happy';
                const template = checked?.getAttribute('data-mood-message') || `<name> is ${labelText}`;
                const me = (document.querySelector('meta[name="user-name"]')?.getAttribute('content') || '')
                    .trim();

                let namePart = '';
                if (selectedChildren.length === 0) {
                    namePart = 'No child';
                } else if (selectedChildren.length === 1) {
                    namePart = selectedChildren[0].closest('.message-child')?.querySelector(
                        '.message-child-name')?.textContent?.trim() || '<name>';
                } else {
                    const names = Array.from(selectedChildren).map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    namePart = names;
                }

                const msg = template
                    .replaceAll('<name>', namePart)
                    .replaceAll('<me>', me || '<me>')
                    .replaceAll('<his>', 'his/her');
                moodNoteInput.value = msg;
            };

            if (moodHours && moodMinutes) {
                moodHours.addEventListener('input', syncMoodDuration);
                moodMinutes.addEventListener('input', syncMoodDuration);
                syncMoodDuration();
            }

            if (moodDateButton && moodDateInput) {
                moodDateButton.addEventListener('click', () => {
                    if (moodDateInput.showPicker) {
                        moodDateInput.showPicker();
                    } else {
                        moodDateInput.focus();
                    }
                });
                moodDateInput.addEventListener('change', () => {
                    moodDateButton.textContent = moodDateInput.value || 'Today';
                });
            }
            if (moodTimeButton && moodTimeInput) {
                moodTimeButton.addEventListener('click', () => {
                    if (moodTimeInput.showPicker) {
                        moodTimeInput.showPicker();
                    } else {
                        moodTimeInput.focus();
                    }
                });
                moodTimeInput.addEventListener('change', () => {
                    moodTimeButton.textContent = formatTime(moodTimeInput.value);
                });
            }

            document.querySelectorAll('input[name="mood_type"]').forEach((input) => {
                input.addEventListener('change', buildMoodNote);
            });
            document.querySelectorAll('#moodModal input[name="mood_children[]"]').forEach((input) => {
                input.addEventListener('change', buildMoodNote);
            });
            buildMoodNote();

            const ensureMoodInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `mood-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendMoodPreview = (input) => {
                if (!moodPreview) {
                    return;
                }
                const inputId = ensureMoodInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = moodForm?.querySelector(
                            `.mood-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    moodPreview.appendChild(wrapper);
                });
            };
            const preserveMoodInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.mood-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'mood-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureMoodInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.moodImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendMoodPreview(freshInput);
                    preserveMoodInput(freshInput);
                });
            };

            if (moodInput && moodPreview) {
                moodInput.addEventListener('change', () => {
                    appendMoodPreview(moodInput);
                    preserveMoodInput(moodInput);
                });
            }

            if (moodAddNoteButton && moodNoteTextarea) {
                moodAddNoteButton.addEventListener('click', () => {
                    moodAddNoteButton.classList.add('d-none');
                    moodNoteTextarea.classList.remove('d-none');
                    const textarea = moodNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            if (roomSelect && moodForm) {
                const moodRoomInput = moodForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (moodRoomInput) {
                        moodRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (moodForm) {
                moodForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(moodForm);
                    try {
                        const response = await fetch(moodForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (moodModal) {
                            moodModal.hide();
                        }
                        moodForm.reset();
                        if (moodMethodInput) {
                            moodMethodInput.value = 'POST';
                        }
                        moodForm.action = '{{ route('moods.store') }}';
                        if (moodPreview) {
                            moodPreview.innerHTML = '';
                        }
                        if (moodRemoveInputs) {
                            moodRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = moodForm.querySelector('.mood-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (moodNoteTextarea) {
                            moodNoteTextarea.classList.add('d-none');
                        }
                        if (moodAddNoteButton) {
                            moodAddNoteButton.classList.remove('d-none');
                        }
                        if (moodNoteExtra) {
                            moodNoteExtra.value = '';
                        }
                        syncMoodDuration();
                        buildMoodNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const milestoneForm = document.querySelector('[data-milestone-form]');
            const milestoneMethodInput = document.querySelector('[data-milestone-method]');
            const milestoneDateButton = document.querySelector('[data-milestone-date]');
            const milestoneTimeButton = document.querySelector('[data-milestone-time]');
            const milestoneDateInput = document.querySelector('[data-milestone-date-input]');
            const milestoneTimeInput = document.querySelector('[data-milestone-time-input]');
            const milestoneHours = document.querySelector('[data-milestone-hours]');
            const milestoneMinutes = document.querySelector('[data-milestone-minutes]');
            const milestoneHoursHidden = document.querySelector('[data-milestone-hours-input]');
            const milestoneMinutesHidden = document.querySelector('[data-milestone-minutes-input]');
            const milestoneNoteInput = document.querySelector('[data-milestone-note]');
            const milestoneAddNoteButton = document.querySelector('[data-milestone-add-note]');
            const milestoneNoteTextarea = document.querySelector('[data-milestone-note-textarea]');
            const milestoneNoteExtra = document.querySelector('[data-milestone-note-extra]');
            const milestonePortfolio = document.querySelector('[data-milestone-portfolio]');
            const milestoneInput = document.querySelector('[data-milestone-images]');
            const milestonePreview = document.querySelector('[data-milestone-preview]');
            const milestoneRemoveInputs = document.querySelector('[data-milestone-remove-inputs]');

            const syncMilestoneDuration = () => {
                if (!milestoneHoursHidden || !milestoneMinutesHidden) {
                    return;
                }
                milestoneHoursHidden.value = milestoneHours?.value || 0;
                milestoneMinutesHidden.value = milestoneMinutes?.value || 0;
            };

            const resolveMilestoneNameValue = () => {
                const selected = Array.from(document.querySelectorAll(
                    '#milestoneModal input[name="milestone_children[]"]:checked'));
                if (selected.length === 1) {
                    const label = selected[0].closest('.message-child');
                    const nameFromList = label?.querySelector('.message-child-name')?.textContent?.trim();
                    if (nameFromList) {
                        return nameFromList;
                    }
                }
                return '<name>';
            };

            const buildMilestoneNote = () => {
                if (!milestoneNoteInput) return;

                const selectedChildren = Array.from(document.querySelectorAll(
                    '#milestoneModal input[name="milestone_children[]"]:checked'));
                const checked = document.querySelector('#milestoneModal input[name="milestone_type"]:checked');
                const labelText = checked?.closest('label')?.querySelector('.form-check-label')?.textContent
                    ?.trim() || 'milestone';
                const template = checked?.getAttribute('data-milestone-message') || `<name> ${labelText}`;
                const me = (document.querySelector('meta[name="user-name"]')?.getAttribute('content') || '')
                    .trim();

                let namePart = '';
                let hisHer = 'his/her';

                if (selectedChildren.length === 0) {
                    namePart = 'No child';
                } else if (selectedChildren.length === 1) {
                    namePart = selectedChildren[0].closest('.message-child')?.querySelector(
                        '.message-child-name')?.textContent?.trim() || '<name>';
                    const gender = (selectedChildren[0].getAttribute('data-child-gender') || '').toLowerCase();
                    if (gender.includes('female') || gender === 'f' || gender === 'girl') {
                        hisHer = 'her';
                    } else if (gender.includes('male') || gender === 'm' || gender === 'boy') {
                        hisHer = 'his';
                    }
                } else {
                    const names = selectedChildren.map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    namePart = names;
                    hisHer = 'their';
                }

                const msg = template
                    .replaceAll('<name>', namePart)
                    .replaceAll('<me>', me || '<me>')
                    .replaceAll('<his>', hisHer);
                milestoneNoteInput.value = msg;
            };

            if (milestoneHours && milestoneMinutes) {
                milestoneHours.addEventListener('input', syncMilestoneDuration);
                milestoneMinutes.addEventListener('input', syncMilestoneDuration);
                syncMilestoneDuration();
            }

            if (milestoneDateButton && milestoneDateInput) {
                milestoneDateButton.addEventListener('click', () => {
                    if (milestoneDateInput.showPicker) {
                        milestoneDateInput.showPicker();
                    } else {
                        milestoneDateInput.focus();
                    }
                });
                milestoneDateInput.addEventListener('change', () => {
                    milestoneDateButton.textContent = milestoneDateInput.value || 'Today';
                });
            }
            if (milestoneTimeButton && milestoneTimeInput) {
                milestoneTimeButton.addEventListener('click', () => {
                    if (milestoneTimeInput.showPicker) {
                        milestoneTimeInput.showPicker();
                    } else {
                        milestoneTimeInput.focus();
                    }
                });
                milestoneTimeInput.addEventListener('change', () => {
                    milestoneTimeButton.textContent = formatTime(milestoneTimeInput.value);
                });
            }

            document.querySelectorAll('#milestoneModal input[name="milestone_type"]').forEach((input) => {
                input.addEventListener('change', buildMilestoneNote);
            });
            document.querySelectorAll('#milestoneModal input[name="milestone_children[]"]').forEach((input) => {
                input.addEventListener('change', buildMilestoneNote);
            });
            buildMilestoneNote();

            const ensureMilestoneInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `milestone-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendMilestonePreview = (input) => {
                if (!milestonePreview) {
                    return;
                }
                const inputId = ensureMilestoneInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = milestoneForm?.querySelector(
                            `.milestone-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    milestonePreview.appendChild(wrapper);
                });
            };
            const preserveMilestoneInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.milestone-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'milestone-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureMilestoneInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.milestoneImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendMilestonePreview(freshInput);
                    preserveMilestoneInput(freshInput);
                });
            };

            if (milestoneInput && milestonePreview) {
                milestoneInput.addEventListener('change', () => {
                    appendMilestonePreview(milestoneInput);
                    preserveMilestoneInput(milestoneInput);
                });
            }

            if (milestoneAddNoteButton && milestoneNoteTextarea) {
                milestoneAddNoteButton.addEventListener('click', () => {
                    milestoneAddNoteButton.classList.add('d-none');
                    milestoneNoteTextarea.classList.remove('d-none');
                    const textarea = milestoneNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            if (roomSelect && milestoneForm) {
                const milestoneRoomInput = milestoneForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (milestoneRoomInput) {
                        milestoneRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (milestoneForm) {
                milestoneForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(milestoneForm);
                    try {
                        const response = await fetch(milestoneForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (milestoneModal) {
                            milestoneModal.hide();
                        }
                        milestoneForm.reset();
                        if (milestoneMethodInput) {
                            milestoneMethodInput.value = 'POST';
                        }
                        milestoneForm.action = '{{ route('milestones.store') }}';
                        if (milestonePreview) {
                            milestonePreview.innerHTML = '';
                        }
                        if (milestoneRemoveInputs) {
                            milestoneRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = milestoneForm.querySelector('.milestone-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (milestoneNoteTextarea) {
                            milestoneNoteTextarea.classList.add('d-none');
                        }
                        if (milestoneAddNoteButton) {
                            milestoneAddNoteButton.classList.remove('d-none');
                        }
                        if (milestoneNoteExtra) {
                            milestoneNoteExtra.value = '';
                        }
                        if (milestonePortfolio) {
                            milestonePortfolio.checked = false;
                        }
                        syncMilestoneDuration();
                        buildMilestoneNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const documentForm = document.querySelector('[data-document-form]');
            const documentMethodInput = document.querySelector('[data-document-method]');
            const documentDateButton = document.querySelector('[data-document-date]');
            const documentTimeButton = document.querySelector('[data-document-time]');
            const documentDateInput = document.querySelector('[data-document-date-input]');
            const documentTimeInput = document.querySelector('[data-document-time-input]');
            const documentFileInput = document.querySelector('[data-document-file]');
            const documentFileName = document.querySelector('[data-document-file-name]');
            const documentTitle = document.querySelector('[data-document-title]');
            const documentNotes = document.querySelector('[data-document-notes]');
            const documentError = document.querySelector('[data-document-error]');

            const hideDocumentError = () => {
                if (!documentError) {
                    return;
                }

                documentError.textContent = '';
                documentError.classList.add('d-none');
            };

            const showDocumentError = (message) => {
                if (!documentError) {
                    return;
                }

                documentError.textContent = message || 'Unable to save document.';
                documentError.classList.remove('d-none');
            };

            const getDocumentErrorMessage = (data) => {
                if (data?.errors && typeof data.errors === 'object') {
                    const firstMessages = Object.values(data.errors).flat().filter(Boolean);
                    if (firstMessages.length > 0) {
                        return firstMessages[0];
                    }
                }

                return data?.message || 'Unable to save document.';
            };

            if (documentDateButton && documentDateInput) {
                documentDateButton.addEventListener('click', () => {
                    if (documentDateInput.showPicker) {
                        documentDateInput.showPicker();
                    } else {
                        documentDateInput.focus();
                    }
                });
                documentDateInput.addEventListener('change', () => {
                    documentDateButton.textContent = documentDateInput.value || 'Today';
                });
            }
            if (documentTimeButton && documentTimeInput) {
                documentTimeButton.addEventListener('click', () => {
                    if (documentTimeInput.showPicker) {
                        documentTimeInput.showPicker();
                    } else {
                        documentTimeInput.focus();
                    }
                });
                documentTimeInput.addEventListener('change', () => {
                    documentTimeButton.textContent = formatTime(documentTimeInput.value);
                });
            }

            if (documentFileInput && documentFileName) {
                documentFileInput.addEventListener('change', () => {
                    const file = documentFileInput.files?.[0];
                    documentFileName.textContent = file ? file.name : '';
                    hideDocumentError();
                });
            }

            if (roomSelect && documentForm) {
                const documentRoomInput = documentForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (documentRoomInput) {
                        documentRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (documentForm) {
                documentForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    hideDocumentError();
                    const formData = new FormData(documentForm);
                    try {
                        const response = await fetch(documentForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            const data = await response.json().catch(() => ({}));
                            showDocumentError(getDocumentErrorMessage(data));
                            return;
                        }
                        hideDocumentError();
                        if (documentModal) {
                            documentModal.hide();
                        }
                        documentForm.reset();
                        if (documentMethodInput) {
                            documentMethodInput.value = 'POST';
                        }
                        documentForm.action = '{{ route('documents.store') }}';
                        if (documentFileName) {
                            documentFileName.textContent = '';
                        }
                        if (documentTitle) {
                            documentTitle.value = '';
                        }
                        if (documentNotes) {
                            documentNotes.value = '';
                        }
                        refreshFeed();
                    } catch (error) {
                        showDocumentError('Unable to save document. Please try again.');
                    }
                });
            }

            const incidentForm = document.querySelector('[data-incident-form]');
            const incidentMethodInput = document.querySelector('[data-incident-method]');
            const incidentDateButton = document.querySelector('[data-incident-date]');
            const incidentTimeButton = document.querySelector('[data-incident-time]');
            const incidentDateInput = document.querySelector('[data-incident-date-input]');
            const incidentTimeInput = document.querySelector('[data-incident-time-input]');
            const incidentHours = document.querySelector('[data-incident-hours]');
            const incidentMinutes = document.querySelector('[data-incident-minutes]');
            const incidentHoursHidden = document.querySelector('[data-incident-hours-input]');
            const incidentMinutesHidden = document.querySelector('[data-incident-minutes-input]');
            const incidentTitle = document.querySelector('[data-incident-title]');
            const incidentNotes = document.querySelector('[data-incident-notes]');
            const incidentStaffOnly = document.querySelector('[data-incident-staff-only]');
            const incidentPrivateNotes = document.querySelector('[data-incident-private-notes]');
            const incidentInput = document.querySelector('[data-incident-images]');
            const incidentPreview = document.querySelector('[data-incident-preview]');
            const incidentRemoveInputs = document.querySelector('[data-incident-remove-inputs]');

            const syncIncidentDuration = () => {
                if (!incidentHoursHidden || !incidentMinutesHidden) {
                    return;
                }
                incidentHoursHidden.value = incidentHours?.value || 0;
                incidentMinutesHidden.value = incidentMinutes?.value || 0;
            };

            if (incidentHours && incidentMinutes) {
                incidentHours.addEventListener('input', syncIncidentDuration);
                incidentMinutes.addEventListener('input', syncIncidentDuration);
                syncIncidentDuration();
            }

            if (incidentDateButton && incidentDateInput) {
                incidentDateButton.addEventListener('click', () => {
                    if (incidentDateInput.showPicker) {
                        incidentDateInput.showPicker();
                    } else {
                        incidentDateInput.focus();
                    }
                });
                incidentDateInput.addEventListener('change', () => {
                    incidentDateButton.textContent = incidentDateInput.value || 'Today';
                });
            }
            if (incidentTimeButton && incidentTimeInput) {
                incidentTimeButton.addEventListener('click', () => {
                    if (incidentTimeInput.showPicker) {
                        incidentTimeInput.showPicker();
                    } else {
                        incidentTimeInput.focus();
                    }
                });
                incidentTimeInput.addEventListener('change', () => {
                    incidentTimeButton.textContent = formatTime(incidentTimeInput.value);
                });
            }

            const ensureIncidentInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `incident-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendIncidentPreview = (input) => {
                if (!incidentPreview) {
                    return;
                }
                const inputId = ensureIncidentInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = incidentForm?.querySelector(
                            `.incident-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    incidentPreview.appendChild(wrapper);
                });
            };
            const preserveIncidentInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.incident-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'incident-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureIncidentInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.incidentImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendIncidentPreview(freshInput);
                    preserveIncidentInput(freshInput);
                });
            };

            if (incidentInput && incidentPreview) {
                incidentInput.addEventListener('change', () => {
                    appendIncidentPreview(incidentInput);
                    preserveIncidentInput(incidentInput);
                });
            }

            if (roomSelect && incidentForm) {
                const incidentRoomInput = incidentForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (incidentRoomInput) {
                        incidentRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (incidentForm) {
                incidentForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(incidentForm);
                    try {
                        const response = await fetch(incidentForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (incidentModal) {
                            incidentModal.hide();
                        }
                        incidentForm.reset();
                        if (incidentMethodInput) {
                            incidentMethodInput.value = 'POST';
                        }
                        incidentForm.action = '{{ route('incident-reports.store') }}';
                        if (incidentPreview) {
                            incidentPreview.innerHTML = '';
                        }
                        if (incidentRemoveInputs) {
                            incidentRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = incidentForm.querySelector('.incident-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (incidentStaffOnly) {
                            incidentStaffOnly.checked = false;
                        }
                        if (incidentPrivateNotes) {
                            incidentPrivateNotes.value = '';
                        }
                        if (incidentTitle) {
                            incidentTitle.value = '';
                        }
                        if (incidentNotes) {
                            incidentNotes.value = '';
                        }
                        syncIncidentDuration();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const needForm = document.querySelector('[data-need-form]');
            const needMethodInput = document.querySelector('[data-need-method]');
            const needNoteInput = document.querySelector('[data-need-note]');
            const needAddNoteButton = document.querySelector('[data-need-add-note]');
            const needNoteTextarea = document.querySelector('[data-need-note-textarea]');
            const needNoteExtra = document.querySelector('[data-need-note-extra]');
            // Need items can be re-rendered when labels are customized per-room, so don't cache the NodeList.
            const getNeedItemInputs = () =>
                needForm ? Array.from(needForm.querySelectorAll('input[name="need_items[]"]')) : [];

            const syncNeedNoteFromItems = () => {
                if (!needForm || !needNoteInput) {
                    return;
                }
                const selectedLabels = getNeedItemInputs()
                    .filter((input) => input.checked)
                    .map((input) => (input.closest('label')?.querySelector('.form-check-label')?.textContent ||
                        '').trim())
                    .filter(Boolean);
                // Always keep this input synced with the checked items.
                // If nothing is selected, clear it so it doesn't show stale values.
                needNoteInput.value = selectedLabels.length > 0 ? `Need: ${selectedLabels.join(', ')}` : '';
            };

            if (needAddNoteButton && needNoteTextarea) {
                needAddNoteButton.addEventListener('click', () => {
                    needAddNoteButton.classList.add('d-none');
                    needNoteTextarea.classList.remove('d-none');
                    const textarea = needNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            if (roomSelect && needForm) {
                const needRoomInput = needForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (needRoomInput) {
                        needRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (needForm) {
                // Event delegation so it keeps working even if the options are re-rendered.
                needForm.addEventListener('change', (event) => {
                    const target = event.target;
                    if (target instanceof HTMLInputElement && target.matches(
                            'input[name="need_items[]"]')) {
                        syncNeedNoteFromItems();
                    }
                });

                needForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    // Ensure the "Need:" text reflects the selected items.
                    syncNeedNoteFromItems();
                    const formData = new FormData(needForm);
                    try {
                        const response = await fetch(needForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (needModal) {
                            needModal.hide();
                        }
                        needForm.reset();
                        if (needMethodInput) {
                            needMethodInput.value = 'POST';
                        }
                        needForm.action = '{{ route('needs.store') }}';
                        if (needNoteInput) {
                            needNoteInput.value = '';
                        }
                        if (needNoteTextarea) {
                            needNoteTextarea.classList.add('d-none');
                        }
                        if (needAddNoteButton) {
                            needAddNoteButton.classList.remove('d-none');
                        }
                        if (needNoteExtra) {
                            needNoteExtra.value = '';
                        }
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const attachNeedItemListeners = () => {
                const needItemInputs = getNeedItemInputs();
                if (needItemInputs.length === 0) {
                    return;
                }
                needItemInputs.forEach((input) => {
                    input.addEventListener('change', () => {
                        syncNeedNoteFromItems();
                    });
                });
            };

            attachNeedItemListeners();

            const behaviorForm = document.querySelector('[data-behavior-form]');
            const behaviorMethodInput = document.querySelector('[data-behavior-method]');
            const behaviorDateButton = document.querySelector('[data-behavior-date]');
            const behaviorTimeButton = document.querySelector('[data-behavior-time]');
            const behaviorDateInput = document.querySelector('[data-behavior-date-input]');
            const behaviorTimeInput = document.querySelector('[data-behavior-time-input]');
            const behaviorAllDay = document.querySelector('[data-behavior-all-day]');
            const behaviorNoteInput = document.querySelector('[data-behavior-note]');
            const behaviorAddNoteButton = document.querySelector('[data-behavior-add-note]');
            const behaviorNoteTextarea = document.querySelector('[data-behavior-note-textarea]');
            const behaviorNoteExtra = document.querySelector('[data-behavior-note-extra]');
            const behaviorOptionsWrap = document.querySelector('[data-behavior-options]');

            const slugifyLabelValue = (label) => {
                return String(label || '')
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9]+/g, '_')
                    .replace(/^_+|_+$/g, '')
                    .slice(0, 50);
            };

            const syncBehaviorNoteFromType = () => {
                if (!behaviorForm || !behaviorNoteInput) {
                    return;
                }
                const checked = behaviorForm.querySelector('input[name="behavior_type"]:checked');
                if (!checked) {
                    behaviorNoteInput.value = '';
                    return;
                }
                const label = checked.closest('label')?.querySelector('.form-check-label')?.textContent
                    ?.trim() || '';
                behaviorNoteInput.value = label ? `Behaviour: ${label}` : '';
            };

            const syncBehaviorLabelsForRoom = async () => {
                try {
                    if (!behaviorOptionsWrap) {
                        return;
                    }
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.behavior.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const labels = Array.isArray(data?.labels) ? data.labels : [];
                    if (labels.length === 0) {
                        return;
                    }

                    behaviorOptionsWrap.innerHTML = '';
                    labels.forEach((row, idx) => {
                        const title = (row && typeof row === 'object') ? (row.title || '') : String(
                            row || '');
                        const color = (row && typeof row === 'object') ? (row.color || '#94a3b8') :
                            '#94a3b8';
                        const value = slugifyLabelValue(title) || `behavior_${idx + 1}`;
                        const labelEl = document.createElement('label');
                        labelEl.className = 'form-check';
                        labelEl.innerHTML = `
                        <input class="form-check-input" type="radio" name="behavior_type" value="${value}">
                        <span class="behavior-color" style="background:${color};"></span>
                        <span class="form-check-label"></span>
                    `;
                        labelEl.querySelector('.form-check-label').textContent = title;
                        behaviorOptionsWrap.appendChild(labelEl);
                    });

                    // Default select first option so save always has a type.
                    const first = behaviorOptionsWrap.querySelector('input[name="behavior_type"]');
                    if (first) {
                        first.checked = true;
                    }
                    syncBehaviorNoteFromType();

                    // Update note as user changes the selection.
                    behaviorOptionsWrap.querySelectorAll('input[name="behavior_type"]').forEach((input) => {
                        input.addEventListener('change', syncBehaviorNoteFromType);
                    });
                } catch (e) {
                    // ignore
                }
            };
            const behaviorStaffOnly = document.querySelector('[data-behavior-staff-only]');
            const behaviorPrivateNotes = document.querySelector('[data-behavior-private-notes]');
            const behaviorInput = document.querySelector('[data-behavior-images]');
            const behaviorPreview = document.querySelector('[data-behavior-preview]');
            const behaviorRemoveInputs = document.querySelector('[data-behavior-remove-inputs]');

            const behaviorTypeLabel = (value) => {
                const map = {
                    uh_oh: 'Uh-oh!',
                    good: 'Good',
                    warning: 'Warning',
                    excellent: 'Excellent'
                };
                return map[value] || 'Behaviour';
            };

            const ensureBehaviorDateTime = () => {
                const nowParts = getNurseryDateTimeParts();
                if (behaviorDateInput && !behaviorDateInput.value) {
                    behaviorDateInput.value = nowParts.date;
                }
                if (behaviorTimeInput && !behaviorTimeInput.value) {
                    behaviorTimeInput.value = nowParts.time;
                }
                if (behaviorDateButton && behaviorDateInput) {
                    behaviorDateButton.textContent = behaviorDateInput.value || 'Today';
                }
                if (behaviorTimeButton) {
                    if (behaviorAllDay?.checked) {
                        behaviorTimeButton.textContent = 'All day';
                    } else if (behaviorTimeInput) {
                        behaviorTimeButton.textContent = formatTime(behaviorTimeInput.value);
                    }
                }
            };

            const toggleBehaviorAllDay = () => {
                if (!behaviorAllDay) {
                    return;
                }
                const checked = behaviorAllDay.checked;
                if (behaviorTimeInput) {
                    behaviorTimeInput.disabled = checked;
                    if (checked) {
                        behaviorTimeInput.value = '';
                    } else if (!behaviorTimeInput.value) {
                        behaviorTimeInput.value = getNurseryDateTimeParts().time;
                    }
                }
                ensureBehaviorDateTime();
            };

            const buildBehaviorNote = () => {
                if (!behaviorNoteInput) {
                    return;
                }
                const checked = document.querySelector('#behaviorModal input[name="behavior_type"]:checked');
                const type = checked?.value || 'uh_oh';
                const label = checked?.closest('label')?.querySelector('.form-check-label')?.textContent
                    ?.trim() || behaviorTypeLabel(type);
                const nextValue = `Behaviour: ${label}`;
                const current = (behaviorNoteInput.value || '').trim();
                if (!current || (current.startsWith('Behavior:') || current.startsWith('Behaviour:'))) {
                    behaviorNoteInput.value = nextValue;
                }
            };

            if (behaviorDateButton && behaviorDateInput) {
                behaviorDateButton.addEventListener('click', () => {
                    if (behaviorDateInput.showPicker) {
                        behaviorDateInput.showPicker();
                    } else {
                        behaviorDateInput.focus();
                    }
                });
                behaviorDateInput.addEventListener('change', ensureBehaviorDateTime);
            }
            if (behaviorTimeButton && behaviorTimeInput) {
                behaviorTimeButton.addEventListener('click', () => {
                    if (behaviorAllDay?.checked) {
                        return;
                    }
                    if (behaviorTimeInput.showPicker) {
                        behaviorTimeInput.showPicker();
                    } else {
                        behaviorTimeInput.focus();
                    }
                });
                behaviorTimeInput.addEventListener('change', ensureBehaviorDateTime);
            }
            if (behaviorAllDay) {
                behaviorAllDay.addEventListener('change', toggleBehaviorAllDay);
            }
            document.querySelectorAll('#behaviorModal input[name="behavior_type"]').forEach((input) => {
                input.addEventListener('change', buildBehaviorNote);
            });
            ensureBehaviorDateTime();
            buildBehaviorNote();

            const ensureBehaviorInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `behavior-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendBehaviorPreview = (input) => {
                if (!behaviorPreview) {
                    return;
                }
                const inputId = ensureBehaviorInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = 'Behaviour attachment';
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = behaviorForm?.querySelector(
                            `.behavior-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    behaviorPreview.appendChild(wrapper);
                });
            };
            const preserveBehaviorInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.behavior-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'behavior-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureBehaviorInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.behaviorImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendBehaviorPreview(freshInput);
                    preserveBehaviorInput(freshInput);
                });
            };

            if (behaviorInput && behaviorPreview) {
                behaviorInput.addEventListener('change', () => {
                    appendBehaviorPreview(behaviorInput);
                    preserveBehaviorInput(behaviorInput);
                });
            }

            if (behaviorAddNoteButton && behaviorNoteTextarea) {
                behaviorAddNoteButton.addEventListener('click', () => {
                    behaviorAddNoteButton.classList.add('d-none');
                    behaviorNoteTextarea.classList.remove('d-none');
                    const textarea = behaviorNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            if (roomSelect && behaviorForm) {
                const behaviorRoomInput = behaviorForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (behaviorRoomInput) {
                        behaviorRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (behaviorForm) {
                behaviorForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(behaviorForm);
                    try {
                        const response = await fetch(behaviorForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (behaviorModal) {
                            behaviorModal.hide();
                        }
                        behaviorForm.reset();
                        if (behaviorMethodInput) {
                            behaviorMethodInput.value = 'POST';
                        }
                        behaviorForm.action = '{{ route('behaviors.store') }}';
                        if (behaviorPreview) {
                            behaviorPreview.innerHTML = '';
                        }
                        if (behaviorRemoveInputs) {
                            behaviorRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = behaviorForm.querySelector('.behavior-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (behaviorNoteTextarea) {
                            behaviorNoteTextarea.classList.add('d-none');
                        }
                        if (behaviorAddNoteButton) {
                            behaviorAddNoteButton.classList.remove('d-none');
                        }
                        if (behaviorNoteExtra) {
                            behaviorNoteExtra.value = '';
                        }
                        if (behaviorStaffOnly) {
                            behaviorStaffOnly.checked = false;
                        }
                        if (behaviorPrivateNotes) {
                            behaviorPrivateNotes.value = '';
                        }
                        toggleBehaviorAllDay();
                        buildBehaviorNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const lessonForm = document.querySelector('[data-lesson-form]');
            const lessonMethodInput = document.querySelector('[data-lesson-method]');
            const lessonDateButton = document.querySelector('[data-lesson-date]');
            const lessonTimeButton = document.querySelector('[data-lesson-time]');
            const lessonUntilButton = document.querySelector('[data-lesson-until-time]');
            const lessonDateInput = document.querySelector('[data-lesson-date-input]');
            const lessonTimeInput = document.querySelector('[data-lesson-time-input]');
            const lessonUntilInput = document.querySelector('[data-lesson-until-time-input]');
            const lessonHoursInput = document.querySelector('[data-lesson-hours]');
            const lessonMinutesInput = document.querySelector('[data-lesson-minutes]');
            const lessonTitleInput = document.querySelector('[data-lesson-title]');
            const lessonNotesInput = document.querySelector('[data-lesson-notes]');
            const lessonStaffOnlyInput = document.querySelector('[data-lesson-staff-only]');
            const lessonFileInput = document.querySelector('[data-lesson-file]');
            const lessonFileName = document.querySelector('[data-lesson-file-name]');

            const ensureLessonScheduleDefaults = () => {
                const nowParts = getNurseryDateTimeParts();
                if (lessonDateInput && !lessonDateInput.value) {
                    lessonDateInput.value = nowParts.date;
                }
                if (lessonTimeInput && !lessonTimeInput.value) {
                    lessonTimeInput.value = nowParts.time;
                }
                if (lessonUntilInput && !lessonUntilInput.value) {
                    lessonUntilInput.value = lessonTimeInput?.value || '';
                }
                if (lessonDateButton && lessonDateInput) {
                    lessonDateButton.textContent = lessonDateInput.value || 'Today';
                }
                if (lessonTimeButton && lessonTimeInput) {
                    lessonTimeButton.textContent = formatTime(lessonTimeInput.value);
                }
                if (lessonUntilButton && lessonUntilInput) {
                    lessonUntilButton.textContent = formatTime(lessonUntilInput.value);
                }
            };

            if (lessonDateButton && lessonDateInput) {
                lessonDateButton.addEventListener('click', () => {
                    if (lessonDateInput.showPicker) {
                        lessonDateInput.showPicker();
                    } else {
                        lessonDateInput.focus();
                    }
                });
                lessonDateInput.addEventListener('change', ensureLessonScheduleDefaults);
            }
            if (lessonTimeButton && lessonTimeInput) {
                lessonTimeButton.addEventListener('click', () => {
                    if (lessonTimeInput.showPicker) {
                        lessonTimeInput.showPicker();
                    } else {
                        lessonTimeInput.focus();
                    }
                });
                lessonTimeInput.addEventListener('change', ensureLessonScheduleDefaults);
            }
            if (lessonUntilButton && lessonUntilInput) {
                lessonUntilButton.addEventListener('click', () => {
                    if (lessonUntilInput.showPicker) {
                        lessonUntilInput.showPicker();
                    } else {
                        lessonUntilInput.focus();
                    }
                });
                lessonUntilInput.addEventListener('change', ensureLessonScheduleDefaults);
            }
            if (lessonFileInput && lessonFileName) {
                lessonFileInput.addEventListener('change', () => {
                    lessonFileName.textContent = lessonFileInput.files?.[0]?.name || '';
                });
            }
            ensureLessonScheduleDefaults();

            if (roomSelect && lessonForm) {
                const lessonRoomInput = lessonForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (lessonRoomInput) {
                        lessonRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (lessonForm) {
                lessonForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(lessonForm);
                    try {
                        const response = await fetch(lessonForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (lessonModal) {
                            lessonModal.hide();
                        }
                        lessonForm.reset();
                        lessonForm.action = '{{ route('lessons.store') }}';
                        if (lessonMethodInput) {
                            lessonMethodInput.value = 'POST';
                        }
                        if (lessonFileName) {
                            lessonFileName.textContent = '';
                        }
                        if (lessonHoursInput) {
                            lessonHoursInput.value = 0;
                        }
                        if (lessonMinutesInput) {
                            lessonMinutesInput.value = 0;
                        }
                        ensureLessonScheduleDefaults();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const nameToFaceForm = document.querySelector('[data-name-to-face-form]');
            const nameToFaceMethodInput = document.querySelector('[data-name-to-face-method]');
            const nameToFaceDateButton = document.querySelector('[data-name-to-face-date]');
            const nameToFaceTimeButton = document.querySelector('[data-name-to-face-time]');
            const nameToFaceDateInput = document.querySelector('[data-name-to-face-date-input]');
            const nameToFaceTimeInput = document.querySelector('[data-name-to-face-time-input]');
            const nameToFaceScopeInput = document.querySelector('[data-name-to-face-scope]');
            const nameToFaceSelectedCount = document.querySelector('[data-name-to-face-selected-count]');
            const nameToFaceSelectAll = document.querySelector('[data-name-to-face-select-all]');
            const nameToFaceChildrenContainer = document.querySelector('[data-name-to-face-children]');
            const nameToFaceInCount = document.querySelector('[data-name-to-face-in-count]');
            const nameToFaceTabButtons = Array.from(document.querySelectorAll('[data-name-to-face-tab]'));
            let nameToFaceChildRows = [];
            let nameToFaceChildInputs = [];

            const refreshNameToFaceChildElements = () => {
                nameToFaceChildRows = Array.from(document.querySelectorAll('[data-name-to-face-child]'));
                nameToFaceChildInputs = Array.from(document.querySelectorAll(
                    '[data-name-to-face-child-input]'));
            };

            refreshNameToFaceChildElements();

            const ensureNameToFaceScheduleDefaults = () => {
                const nowParts = getNurseryDateTimeParts();
                if (nameToFaceDateInput && !nameToFaceDateInput.value) {
                    nameToFaceDateInput.value = nowParts.date;
                }
                if (nameToFaceTimeInput && !nameToFaceTimeInput.value) {
                    nameToFaceTimeInput.value = nowParts.time;
                }
                if (nameToFaceDateButton && nameToFaceDateInput) {
                    nameToFaceDateButton.textContent = nameToFaceDateInput.value || 'Today';
                }
                if (nameToFaceTimeButton && nameToFaceTimeInput) {
                    nameToFaceTimeButton.textContent = formatTime(nameToFaceTimeInput.value);
                }
            };

            const applyNameToFaceScope = (scope) => {
                if (nameToFaceScopeInput) {
                    nameToFaceScopeInput.value = scope;
                }
                nameToFaceTabButtons.forEach((button) => {
                    button.classList.toggle('active', button.getAttribute('data-name-to-face-tab') ===
                        scope);
                });
                nameToFaceChildRows.forEach((row) => {
                    const show = scope === 'all' || row.getAttribute('data-scope-in') === '1';
                    row.classList.toggle('d-none', !show);
                });
                const visibleInputs = nameToFaceChildRows
                    .filter((row) => !row.classList.contains('d-none'))
                    .map((row) => row.querySelector('input[name=\"name_to_face_children[]\"]'))
                    .filter(Boolean);
                if (nameToFaceSelectAll) {
                    const allVisibleSelected = visibleInputs.length > 0 && visibleInputs.every((input) => input
                        .checked);
                    nameToFaceSelectAll.textContent = allVisibleSelected ? 'Unselect All' : 'Select All';
                }
            };

            const syncNameToFaceSelectedCount = () => {
                const selected = nameToFaceChildInputs.filter((input) => input.checked).length;
                if (nameToFaceSelectedCount) {
                    nameToFaceSelectedCount.textContent = `${selected} selected`;
                }
                const scope = nameToFaceScopeInput?.value || 'all';
                applyNameToFaceScope(scope);
            };

            if (nameToFaceDateButton && nameToFaceDateInput) {
                nameToFaceDateButton.addEventListener('click', () => {
                    if (nameToFaceDateInput.showPicker) {
                        nameToFaceDateInput.showPicker();
                    } else {
                        nameToFaceDateInput.focus();
                    }
                });
                nameToFaceDateInput.addEventListener('change', ensureNameToFaceScheduleDefaults);
            }
            if (nameToFaceTimeButton && nameToFaceTimeInput) {
                nameToFaceTimeButton.addEventListener('click', () => {
                    if (nameToFaceTimeInput.showPicker) {
                        nameToFaceTimeInput.showPicker();
                    } else {
                        nameToFaceTimeInput.focus();
                    }
                });
                nameToFaceTimeInput.addEventListener('change', ensureNameToFaceScheduleDefaults);
            }
            nameToFaceTabButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const scope = button.getAttribute('data-name-to-face-tab') || 'all';
                    applyNameToFaceScope(scope);
                });
            });
            nameToFaceChildInputs.forEach((input) => {
                input.addEventListener('change', syncNameToFaceSelectedCount);
            });
            if (nameToFaceSelectAll) {
                nameToFaceSelectAll.addEventListener('click', () => {
                    const visibleRows = nameToFaceChildRows.filter((row) => !row.classList.contains(
                        'd-none'));
                    const visibleInputs = visibleRows
                        .map((row) => row.querySelector('input[name=\"name_to_face_children[]\"]'))
                        .filter(Boolean);
                    const allVisibleSelected = visibleInputs.length > 0 && visibleInputs.every((input) =>
                        input.checked);
                    visibleInputs.forEach((input) => {
                        input.checked = !allVisibleSelected;
                    });
                    syncNameToFaceSelectedCount();
                });
            }
            const resolveDefaultNameToFaceScope = () => {
                const inCount = document.querySelector('[data-name-to-face-in-count]')?.textContent?.trim();
                return inCount === '0' ? 'all' : 'in';
            };

            const renderNameToFaceChildren = (children) => {
                if (!nameToFaceChildrenContainer) {
                    return;
                }

                const selectedIds = new Set(
                    nameToFaceChildInputs
                    .filter((input) => input.checked)
                    .map((input) => String(input.value))
                );

                if (nameToFaceInCount) {
                    nameToFaceInCount.textContent = String(children.filter((child) => child.is_in).length);
                }

                if (!children.length) {
                    nameToFaceChildrenContainer.innerHTML =
                        '<div class="text-muted small">No children available.</div>';
                    refreshNameToFaceChildElements();
                    if (nameToFaceScopeInput) {
                        nameToFaceScopeInput.value = 'all';
                    }
                    applyNameToFaceScope('all');
                    syncNameToFaceSelectedCount();
                    return;
                }

                nameToFaceChildrenContainer.innerHTML = children.map((child) => {
                    const childName = child?.name || 'Child';
                    const childId = String(child?.id ?? '');
                    const childInitial = window.nfInitials ? window.nfInitials(childName) : (childName.trim().charAt(0) || 'C').toUpperCase();
                    const avatarMarkup = child?.photo_url ?
                        `<img src="${escapeHtml(child.photo_url)}" alt="${escapeHtml(childName)}">` :
                        `<span>${escapeHtml(childInitial)}</span>`;
                    const checkedAttr = selectedIds.has(childId) ? ' checked' : '';
                    const roomIdAttr = child?.room_id ?
                        ` data-child-room-id="${escapeHtml(child.room_id)}"` : '';

                    return `<label class="name-to-face-child" data-name-to-face-child data-scope-in="${child.is_in ? 1 : 0}">
                                <input type="checkbox" name="name_to_face_children[]" value="${escapeHtml(childId)}" data-name-to-face-child-input${roomIdAttr}${checkedAttr}>
                                <span class="name-to-face-child-name">${escapeHtml(childName)}</span>
                                <span class="name-to-face-child-avatar">
                                    ${avatarMarkup}
                                </span>
                            </label>`;
                }).join('');

                refreshNameToFaceChildElements();
                annotateChildRoomInputs(nameToFaceChildrenContainer);

                const currentScope = nameToFaceScopeInput?.value || resolveDefaultNameToFaceScope();
                const hasInChildren = children.some((child) => child.is_in);
                const nextScope = currentScope === 'in' && !hasInChildren ? resolveDefaultNameToFaceScope() :
                    currentScope;

                if (nameToFaceScopeInput) {
                    nameToFaceScopeInput.value = nextScope;
                }

                applyNameToFaceScope(nextScope);
                syncNameToFaceSelectedCount();
            };

            const syncChildDependentUi = () => {
                const callbacks = [
                    () => buildBottleNote(),
                    () => updateDiaperFields(),
                    () => buildHealthNote(),
                    () => updateHeightValue(),
                    () => updateWeightValue(),
                    () => updateHeadSizeValue(),
                    () => buildMoodNote(),
                    () => buildMilestoneNote(),
                    () => buildNursingNote(),
                    () => buildBathNote(),
                    () => buildSignNote(),
                    () => buildSolidNote(),
                    () => buildPottyNote(),
                    () => buildCupNote(),
                    () => buildActivityNote(),
                    () => updateSleepFormUi(),
                    () => syncNameToFaceSelectedCount(),
                ];

                callbacks.forEach((callback) => {
                    try {
                        callback();
                    } catch (error) {
                        // No-op on missing modal helpers.
                    }
                });
            };



// const refreshChildrenForRoom = async (skipUIRefresh = false) => {
//     if (!roomSelect) {
//         return;
//     }

//     const url = new URL(childrenEndpoint, window.location.origin);
//     if (roomSelect.value) {
//         url.searchParams.set('room_id', roomSelect.value);
//     }
//     if (homeDateInput?.value) {
//         url.searchParams.set('date', homeDateInput.value);
//     }

//     try {
//         const response = await fetch(url.toString(), {
//             headers: {
//                 'X-Requested-With': 'XMLHttpRequest',
//                 'Accept': 'application/json',
//             },
//         });

//         if (!response.ok) {
//             return;
//         }

//         const data = await response.json();
//         const children = Array.isArray(data?.children) ? data.children : [];

//         // Log for debugging
//         console.log('Refreshing children data:', children.map(c => ({ 
//             id: c.id, 
//             name: c.name, 
//             is_signed_in: c.is_signed_in 
//         })));

//         // Update ALL child containers - including sign modals that are currently open
//         document.querySelectorAll('.message-children').forEach((container) => {
//             renderMessageChildContainer(container, children);
//         });
        
//         if (typeof renderNameToFaceChildren === 'function') {
//             renderNameToFaceChildren(children);
//         }
        
//         if (typeof syncChildDependentUi === 'function') {
//             syncChildDependentUi();
//         }
//     } catch (error) {
//         console.error('Error loading children:', error);
//     }
// };

// FIXED: Refresh children with correct sign-in state
const refreshChildrenForRoom = async (skipUIRefresh = false) => {
    if (!roomSelect) {
        return;
    }

    const url = new URL(childrenEndpoint, window.location.origin);
    if (roomSelect.value) {
        url.searchParams.set('room_id', roomSelect.value);
    }
    if (homeDateInput?.value) {
        url.searchParams.set('date', homeDateInput.value);
    }

    try {
        const response = await fetch(url.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();
        if (!Array.isArray(data?.children)) {
            return;
        }

        const children = data.children;
        rememberChildRoomIds(children);
        refreshChildrenOverviewCards(children);

        // Update ALL child containers - including sign modals that are currently open
        document.querySelectorAll('.message-children').forEach((container) => {
            renderMessageChildContainer(container, children);
        });
        
        if (typeof renderNameToFaceChildren === 'function') {
            renderNameToFaceChildren(children);
        }
        
        if (typeof syncChildDependentUi === 'function') {
            syncChildDependentUi();
        }

        if (typeof applyChildrenSearch === 'function') {
            applyChildrenSearch();
        } else if (typeof syncChildrenCarousel === 'function') {
            syncChildrenCarousel();
        }

        annotateChildRoomInputs();
        
        // CRITICAL FIX: Update sign modal buttons based on availability
        // Update Sign In button visibility
        const signInBtn = document.querySelector('[data-sign-in-trigger]');
        const signOutBtn = document.querySelector('[data-sign-out-trigger]');
        
        const signedInChildren = children.filter(c => c.is_signed_in === true);
        const signedOutChildren = children.filter(c => c.is_signed_in === false);
        
        // Optionally disable/enable buttons based on availability
        if (signInBtn) {
            const signInBtnParent = signInBtn.closest('.home-action-item');
            if (signInBtnParent) {
                if (signedOutChildren.length === 0) {
                    signInBtnParent.style.opacity = '0.5';
                    signInBtnParent.title = 'No children available to sign in';
                } else {
                    signInBtnParent.style.opacity = '1';
                    signInBtnParent.title = '';
                }
            }
        }
        
        if (signOutBtn) {
            const signOutBtnParent = signOutBtn.closest('.home-action-item');
            if (signOutBtnParent) {
                if (signedInChildren.length === 0) {
                    signOutBtnParent.style.opacity = '0.5';
                    signOutBtnParent.title = 'No children are signed in';
                } else {
                    signOutBtnParent.style.opacity = '1';
                    signOutBtnParent.title = '';
                }
            }
        }
        
    } catch (error) {
        console.error('Error loading children:', error);
    }
};

            ensureNameToFaceScheduleDefaults();
            const defaultNameToFaceScope = resolveDefaultNameToFaceScope();
            if (nameToFaceScopeInput) {
                nameToFaceScopeInput.value = defaultNameToFaceScope;
            }
            applyNameToFaceScope(defaultNameToFaceScope);
            syncNameToFaceSelectedCount();

            if (roomSelect && nameToFaceForm) {
                const nameToFaceRoomInput = nameToFaceForm.querySelector('input[name=\"room_id\"]');
                roomSelect.addEventListener('change', () => {
                    if (nameToFaceRoomInput) {
                        nameToFaceRoomInput.value = roomSelect.value;
                    }
                });
            }

            document.addEventListener('change', (event) => {
                if (
                    !(event.target instanceof HTMLInputElement) ||
                    !['checkbox', 'radio'].includes(event.target.type)
                ) {
                    return;
                }

                const childInputHandlers = {
                    'bottle_children[]': () => buildBottleNote(),
                    'diaper_children[]': () => updateDiaperFields(),
                    'sleep_children[]': () => updateSleepFormUi(),
                    'health_children[]': () => buildHealthNote(),
                    'height_children[]': () => updateHeightValue(),
                    'weight_children[]': () => updateWeightValue(),
                    'head_size_children[]': () => updateHeadSizeValue(),
                    'mood_children[]': () => buildMoodNote(),
                    'milestone_children[]': () => buildMilestoneNote(),
                    'name_to_face_children[]': () => syncNameToFaceSelectedCount(),
                    'nursing_children[]': () => buildNursingNote(),
                    'bath_children[]': () => buildBathNote(),
                    'sign_children[]': () => buildSignNote(),
                    'solid_children[]': () => buildSolidNote(),
                    'potty_children[]': () => buildPottyNote(),
                    'cup_children[]': () => buildCupNote(),
                    'activity_children[]': () => buildActivityNote(),
                };

                const handler = childInputHandlers[event.target.name];
                if (typeof handler === 'function') {
                    handler();
                }
            });

            if (nameToFaceForm) {
                nameToFaceForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(nameToFaceForm);
                    try {
                        const response = await fetch(nameToFaceForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (nameToFaceModal) {
                            nameToFaceModal.hide();
                        }
                        nameToFaceForm.reset();
                        nameToFaceForm.action = '{{ route('name-to-faces.store') }}';
                        if (nameToFaceMethodInput) {
                            nameToFaceMethodInput.value = 'POST';
                        }
                        if (nameToFaceScopeInput) {
                            nameToFaceScopeInput.value = resolveDefaultNameToFaceScope();
                        }
                        applyNameToFaceScope(resolveDefaultNameToFaceScope());
                        syncNameToFaceSelectedCount();
                        ensureNameToFaceScheduleDefaults();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const nursingForm = document.querySelector('[data-nursing-form]');
            const nursingMethodInput = document.querySelector('[data-nursing-method]');
            const nursingDateButton = document.querySelector('[data-nursing-date]');
            const nursingTimeButton = document.querySelector('[data-nursing-time]');
            const nursingDateInput = document.querySelector('[data-nursing-date-input]');
            const nursingTimeInput = document.querySelector('[data-nursing-time-input]');
            const nursingHoursInput = document.querySelector('[data-nursing-hours]');
            const nursingMinutesInput = document.querySelector('[data-nursing-minutes]');
            const nursingHoursHidden = document.querySelector('[data-nursing-hours-input]');
            const nursingMinutesHidden = document.querySelector('[data-nursing-minutes-input]');
            const nursingLeftInput = document.querySelector('[data-nursing-left]');
            const nursingRightInput = document.querySelector('[data-nursing-right]');
            const nursingNoteInput = document.querySelector('[data-nursing-note]');
            const nursingAddNoteButton = document.querySelector('[data-nursing-add-note]');
            const nursingNoteTextarea = document.querySelector('[data-nursing-note-textarea]');
            const nursingNoteExtra = document.querySelector('[data-nursing-note-extra]');
            const nursingImageInput = document.querySelector('[data-nursing-images]');
            const nursingPreview = document.querySelector('[data-nursing-preview]');
            const nursingRemoveInputs = document.querySelector('[data-nursing-remove-inputs]');

            const ensureNursingScheduleDefaults = () => {
                const nowParts = getNurseryDateTimeParts();
                if (nursingDateInput && !nursingDateInput.value) {
                    nursingDateInput.value = nowParts.date;
                }
                if (nursingTimeInput && !nursingTimeInput.value) {
                    nursingTimeInput.value = nowParts.time;
                }
                if (nursingDateButton && nursingDateInput) {
                    nursingDateButton.textContent = nursingDateInput.value || 'Today';
                }
                if (nursingTimeButton && nursingTimeInput) {
                    nursingTimeButton.textContent = formatTime(nursingTimeInput.value);
                }
                if (nursingHoursHidden && nursingHoursInput) {
                    nursingHoursHidden.value = nursingHoursInput.value || '0';
                }
                if (nursingMinutesHidden && nursingMinutesInput) {
                    nursingMinutesHidden.value = nursingMinutesInput.value || '0';
                }
            };

            const buildNursingNote = () => {
                if (!nursingNoteInput) return;

                const selected = Array.from(document.querySelectorAll(
                    '#nursingModal input[name="nursing_children[]"]:checked'));
                const leftMins = parseInt(document.querySelector('[data-nursing-left]')?.value || '0', 10);
                const rightMins = parseInt(document.querySelector('[data-nursing-right]')?.value || '0', 10);
                const totalMins = leftMins + rightMins;
                const durationText = totalMins > 0 ? ` for ${totalMins} min` : '';

                if (selected.length === 0) {
                    nursingNoteInput.value = `No child selected - nursed${durationText}`;
                } else if (selected.length === 1) {
                    const name = selected[0]?.closest('label')?.querySelector('.message-child-name')
                        ?.textContent?.trim() || 'Child';
                    nursingNoteInput.value = `${name} nursed${durationText}`;
                } else {
                    const names = selected.map(child =>
                        child.closest('label')?.querySelector('.message-child-name')?.textContent?.trim() ||
                        'Child'
                    ).join(', ');
                    nursingNoteInput.value = `${names} nursed${durationText}`;
                }
            };

            if (nursingDateButton && nursingDateInput) {
                nursingDateButton.addEventListener('click', () => {
                    if (nursingDateInput.showPicker) {
                        nursingDateInput.showPicker();
                    } else {
                        nursingDateInput.focus();
                    }
                });
                nursingDateInput.addEventListener('change', ensureNursingScheduleDefaults);
            }
            if (nursingTimeButton && nursingTimeInput) {
                nursingTimeButton.addEventListener('click', () => {
                    if (nursingTimeInput.showPicker) {
                        nursingTimeInput.showPicker();
                    } else {
                        nursingTimeInput.focus();
                    }
                });
                nursingTimeInput.addEventListener('change', ensureNursingScheduleDefaults);
            }
            if (nursingHoursInput) {
                nursingHoursInput.addEventListener('input', ensureNursingScheduleDefaults);
            }
            if (nursingMinutesInput) {
                nursingMinutesInput.addEventListener('input', ensureNursingScheduleDefaults);
            }

            document.querySelectorAll('#nursingModal input[name="nursing_children[]"]').forEach((input) => {
                input.addEventListener('change', () => {
                    buildNursingNote();
                });
            });

            if (nursingAddNoteButton && nursingNoteTextarea) {
                nursingAddNoteButton.addEventListener('click', () => {
                    nursingNoteTextarea.classList.remove('d-none');
                    nursingAddNoteButton.classList.add('d-none');
                });
            }

            const ensureNursingInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `nursing-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendNursingPreview = (input) => {
                if (!nursingPreview) {
                    return;
                }
                const inputId = ensureNursingInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = 'Nursing attachment';
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = nursingForm?.querySelector(
                            `.nursing-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    nursingPreview.appendChild(wrapper);
                });
            };
            const preserveNursingInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.nursing-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'nursing-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureNursingInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.multiple = true;
                freshInput.accept = input.accept || 'image/*';
                freshInput.className = 'd-none';
                freshInput.setAttribute('data-nursing-images', '');
                label.insertBefore(freshInput, label.firstChild);
                freshInput.addEventListener('change', () => {
                    preserveNursingInput(freshInput);
                    appendNursingPreview(freshInput);
                });
            };

            if (nursingImageInput) {
                nursingImageInput.addEventListener('change', () => {
                    preserveNursingInput(nursingImageInput);
                    appendNursingPreview(nursingImageInput);
                });
            }

            ensureNursingScheduleDefaults();
            buildNursingNote();

            if (roomSelect && nursingForm) {
                const nursingRoomInput = nursingForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (nursingRoomInput) {
                        nursingRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (nursingForm) {
                nursingForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    ensureNursingScheduleDefaults();
                    buildNursingNote();
                    const formData = new FormData(nursingForm);
                    try {
                        const response = await fetch(nursingForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (nursingModal) {
                            nursingModal.hide();
                        }
                        nursingForm.reset();
                        nursingForm.action = '{{ route('nursings.store') }}';
                        if (nursingMethodInput) {
                            nursingMethodInput.value = 'POST';
                        }
                        if (nursingNoteInput) {
                            nursingNoteInput.value = '';
                        }
                        if (nursingNoteTextarea) {
                            nursingNoteTextarea.classList.add('d-none');
                        }
                        if (nursingAddNoteButton) {
                            nursingAddNoteButton.classList.remove('d-none');
                        }
                        if (nursingNoteExtra) {
                            nursingNoteExtra.value = '';
                        }
                        if (nursingPreview) {
                            nursingPreview.innerHTML = '';
                        }
                        if (nursingRemoveInputs) {
                            nursingRemoveInputs.innerHTML = '';
                        }
                        if (nursingHoursInput) {
                            nursingHoursInput.value = 0;
                        }
                        if (nursingMinutesInput) {
                            nursingMinutesInput.value = 0;
                        }
                        if (nursingLeftInput) {
                            nursingLeftInput.value = 0;
                        }
                        if (nursingRightInput) {
                            nursingRightInput.value = 0;
                        }
                        ensureNursingScheduleDefaults();
                        buildNursingNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const pumpingForm = document.querySelector('[data-pumping-form]');
            const pumpingMethodInput = document.querySelector('[data-pumping-method]');
            const pumpingDateButton = document.querySelector('[data-pumping-date]');
            const pumpingTimeButton = document.querySelector('[data-pumping-time]');
            const pumpingDateInput = document.querySelector('[data-pumping-date-input]');
            const pumpingTimeInput = document.querySelector('[data-pumping-time-input]');
            const pumpingHoursInput = document.querySelector('[data-pumping-hours]');
            const pumpingMinutesInput = document.querySelector('[data-pumping-minutes]');
            const pumpingHoursHidden = document.querySelector('[data-pumping-hours-input]');
            const pumpingMinutesHidden = document.querySelector('[data-pumping-minutes-input]');
            const pumpingBottleLabel = document.querySelector('[data-pumping-bottle-label]');
            const pumpingVolume = document.querySelector('[data-pumping-volume]');
            const pumpingNoteInput = document.querySelector('[data-pumping-note]');
            const pumpingEditNoteButton = document.querySelector('[data-pumping-edit-note]');
            const pumpingAddNoteButton = document.querySelector('[data-pumping-add-note]');
            const pumpingNoteTextarea = document.querySelector('[data-pumping-note-textarea]');
            const pumpingNoteExtra = document.querySelector('[data-pumping-note-extra]');
            const pumpingImageInput = document.querySelector('[data-pumping-images]');
            const pumpingPreview = document.querySelector('[data-pumping-preview]');
            const pumpingRemoveInputs = document.querySelector('[data-pumping-remove-inputs]');

            const ensurePumpingScheduleDefaults = () => {
                const nowParts = getNurseryDateTimeParts();
                if (pumpingDateInput && !pumpingDateInput.value) {
                    pumpingDateInput.value = nowParts.date;
                }
                if (pumpingTimeInput && !pumpingTimeInput.value) {
                    pumpingTimeInput.value = nowParts.time;
                }
                if (pumpingDateButton && pumpingDateInput) {
                    pumpingDateButton.textContent = pumpingDateInput.value || 'Today';
                }
                if (pumpingTimeButton && pumpingTimeInput) {
                    pumpingTimeButton.textContent = formatTime(pumpingTimeInput.value);
                }
                if (pumpingHoursHidden && pumpingHoursInput) {
                    pumpingHoursHidden.value = pumpingHoursInput.value || '0';
                }
                if (pumpingMinutesHidden && pumpingMinutesInput) {
                    pumpingMinutesHidden.value = pumpingMinutesInput.value || '0';
                }
            };

            const buildPumpingNote = () => {
                if (!pumpingNoteInput || !pumpingVolume) {
                    return;
                }
                if (pumpingNoteInput.dataset.manual === '1') {
                    return;
                }
                const vol = pumpingVolume.value || '0';
                const unit = 'oz';
                pumpingNoteInput.value = `${vol} ${unit} Expressed`;
            };

            if (pumpingDateButton && pumpingDateInput) {
                pumpingDateButton.addEventListener('click', () => {
                    if (pumpingDateInput.showPicker) {
                        pumpingDateInput.showPicker();
                    } else {
                        pumpingDateInput.focus();
                    }
                });
                pumpingDateInput.addEventListener('change', ensurePumpingScheduleDefaults);
            }
            if (pumpingTimeButton && pumpingTimeInput) {
                pumpingTimeButton.addEventListener('click', () => {
                    if (pumpingTimeInput.showPicker) {
                        pumpingTimeInput.showPicker();
                    } else {
                        pumpingTimeInput.focus();
                    }
                });
                pumpingTimeInput.addEventListener('change', ensurePumpingScheduleDefaults);
            }
            if (pumpingHoursInput) {
                pumpingHoursInput.addEventListener('input', ensurePumpingScheduleDefaults);
            }
            if (pumpingMinutesInput) {
                pumpingMinutesInput.addEventListener('input', ensurePumpingScheduleDefaults);
            }
            if (pumpingVolume) {
                pumpingVolume.addEventListener('change', () => {
                    buildPumpingNote();
                });
            }

            if (pumpingEditNoteButton && pumpingNoteInput) {
                pumpingEditNoteButton.addEventListener('click', () => {
                    const isReadonly = pumpingNoteInput.hasAttribute('readonly');
                    if (isReadonly) {
                        pumpingNoteInput.removeAttribute('readonly');
                        pumpingNoteInput.dataset.manual = '1';
                        pumpingEditNoteButton.textContent = 'Done';
                        pumpingNoteInput.focus();
                    } else {
                        pumpingNoteInput.setAttribute('readonly', 'readonly');
                        pumpingEditNoteButton.textContent = 'Edit';
                    }
                });
            }

            if (pumpingAddNoteButton && pumpingNoteTextarea) {
                pumpingAddNoteButton.addEventListener('click', () => {
                    pumpingNoteTextarea.classList.remove('d-none');
                    pumpingAddNoteButton.classList.add('d-none');
                });
            }

            const ensurePumpingInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `pumping-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendPumpingPreview = (input) => {
                if (!pumpingPreview) {
                    return;
                }
                const inputId = ensurePumpingInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = 'Pumping attachment';
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = pumpingForm?.querySelector(
                            `.pumping-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    pumpingPreview.appendChild(wrapper);
                });
            };
            const preservePumpingInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.pumping-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'pumping-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensurePumpingInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.multiple = true;
                freshInput.accept = input.accept || 'image/*';
                freshInput.className = 'd-none';
                freshInput.setAttribute('data-pumping-images', '');
                label.insertBefore(freshInput, label.firstChild);
                freshInput.addEventListener('change', () => {
                    preservePumpingInput(freshInput);
                    appendPumpingPreview(freshInput);
                });
            };

            if (pumpingImageInput) {
                pumpingImageInput.addEventListener('change', () => {
                    preservePumpingInput(pumpingImageInput);
                    appendPumpingPreview(pumpingImageInput);
                });
            }

            ensurePumpingScheduleDefaults();
            buildPumpingNote();

            if (roomSelect && pumpingForm) {
                const pumpingRoomInput = pumpingForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (pumpingRoomInput) {
                        pumpingRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (pumpingForm) {
                pumpingForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    ensurePumpingScheduleDefaults();
                    buildPumpingNote();
                    const formData = new FormData(pumpingForm);
                    try {
                        const response = await fetch(pumpingForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (pumpingModal) {
                            pumpingModal.hide();
                        }
                        pumpingForm.reset();
                        pumpingForm.action = '{{ route('pumpings.store') }}';
                        if (pumpingMethodInput) {
                            pumpingMethodInput.value = 'POST';
                        }
                        if (pumpingNoteInput) {
                            pumpingNoteInput.value = '';
                            pumpingNoteInput.dataset.manual = '0';
                            pumpingNoteInput.setAttribute('readonly', 'readonly');
                        }
                        if (pumpingEditNoteButton) {
                            pumpingEditNoteButton.textContent = 'Edit';
                        }
                        if (pumpingNoteTextarea) {
                            pumpingNoteTextarea.classList.add('d-none');
                        }
                        if (pumpingAddNoteButton) {
                            pumpingAddNoteButton.classList.remove('d-none');
                        }
                        if (pumpingNoteExtra) {
                            pumpingNoteExtra.value = '';
                        }
                        if (pumpingPreview) {
                            pumpingPreview.innerHTML = '';
                        }
                        if (pumpingRemoveInputs) {
                            pumpingRemoveInputs.innerHTML = '';
                        }
                        if (pumpingHoursInput) {
                            pumpingHoursInput.value = 0;
                        }
                        if (pumpingMinutesInput) {
                            pumpingMinutesInput.value = 0;
                        }
                        if (pumpingBottleLabel) {
                            pumpingBottleLabel.value = '';
                        }
                        if (pumpingVolume) {
                            pumpingVolume.value = '10';
                        }
                        ensurePumpingScheduleDefaults();
                        buildPumpingNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const bathForm = document.querySelector('[data-bath-form]');
            const bathMethodInput = document.querySelector('[data-bath-method]');
            const bathDateButton = document.querySelector('[data-bath-date]');
            const bathTimeButton = document.querySelector('[data-bath-time]');
            const bathDateInput = document.querySelector('[data-bath-date-input]');
            const bathTimeInput = document.querySelector('[data-bath-time-input]');
            const bathHoursInput = document.querySelector('[data-bath-hours]');
            const bathMinutesInput = document.querySelector('[data-bath-minutes]');
            const bathHoursHidden = document.querySelector('[data-bath-hours-input]');
            const bathMinutesHidden = document.querySelector('[data-bath-minutes-input]');
            const bathItemInputs = Array.from(document.querySelectorAll('#bathModal input[name="bath_items[]"]'));
            const bathNoteInput = document.querySelector('[data-bath-note]');
            const bathAddNoteButton = document.querySelector('[data-bath-add-note]');
            const bathNoteTextarea = document.querySelector('[data-bath-note-textarea]');
            const bathNoteExtra = document.querySelector('[data-bath-note-extra]');
            const bathImageInput = document.querySelector('[data-bath-images]');
            const bathPreview = document.querySelector('[data-bath-preview]');
            const bathRemoveInputs = document.querySelector('[data-bath-remove-inputs]');

            const ensureBathScheduleDefaults = () => {
                const nowParts = getNurseryDateTimeParts();
                if (bathDateInput && !bathDateInput.value) {
                    bathDateInput.value = nowParts.date;
                }
                if (bathTimeInput && !bathTimeInput.value) {
                    bathTimeInput.value = nowParts.time;
                }
                if (bathDateButton && bathDateInput) {
                    bathDateButton.textContent = bathDateInput.value || 'Today';
                }
                if (bathTimeButton && bathTimeInput) {
                    bathTimeButton.textContent = formatTime(bathTimeInput.value);
                }
                if (bathHoursHidden && bathHoursInput) {
                    bathHoursHidden.value = bathHoursInput.value || '0';
                }
                if (bathMinutesHidden && bathMinutesInput) {
                    bathMinutesHidden.value = bathMinutesInput.value || '0';
                }
            };

            const buildBathNote = () => {
                if (!bathNoteInput) return;

                const selected = Array.from(document.querySelectorAll(
                    '#bathModal input[name="bath_children[]"]:checked'));
                const items = Array.from(document.querySelectorAll(
                        '#bathModal input[name="bath_items[]"]:checked'))
                    .map(item => item.closest('label')?.querySelector('.form-check-label')?.textContent
                    ?.trim() || '')
                    .filter(Boolean);

                const itemsText = items.length > 0 ? ` (${items.join(', ')})` : '';

                if (selected.length === 0) {
                    bathNoteInput.value = `No child selected: Bath${itemsText}`;
                } else if (selected.length === 1) {
                    const name = selected[0]?.closest('label')?.querySelector('.message-child-name')
                        ?.textContent?.trim() || 'Child';
                    bathNoteInput.value = `${name}: Bath${itemsText}`;
                } else {
                    const names = selected.map(child =>
                        child.closest('label')?.querySelector('.message-child-name')?.textContent?.trim() ||
                        'Child'
                    ).join(', ');
                    bathNoteInput.value = `${names}: Bath${itemsText}`;
                }
            };

            if (bathDateButton && bathDateInput) {
                bathDateButton.addEventListener('click', () => {
                    if (bathDateInput.showPicker) {
                        bathDateInput.showPicker();
                    } else {
                        bathDateInput.focus();
                    }
                });
                bathDateInput.addEventListener('change', ensureBathScheduleDefaults);
            }
            if (bathTimeButton && bathTimeInput) {
                bathTimeButton.addEventListener('click', () => {
                    if (bathTimeInput.showPicker) {
                        bathTimeInput.showPicker();
                    } else {
                        bathTimeInput.focus();
                    }
                });
                bathTimeInput.addEventListener('change', ensureBathScheduleDefaults);
            }
            if (bathHoursInput) {
                bathHoursInput.addEventListener('input', ensureBathScheduleDefaults);
            }
            if (bathMinutesInput) {
                bathMinutesInput.addEventListener('input', ensureBathScheduleDefaults);
            }

            document.querySelectorAll('#bathModal input[name="bath_children[]"]').forEach((input) => {
                input.addEventListener('change', () => {
                    buildBathNote();
                });
            });

            if (bathAddNoteButton && bathNoteTextarea) {
                bathAddNoteButton.addEventListener('click', () => {
                    bathNoteTextarea.classList.remove('d-none');
                    bathAddNoteButton.classList.add('d-none');
                });
            }

            const ensureBathInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `bath-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendBathPreview = (input) => {
                if (!bathPreview) {
                    return;
                }
                const inputId = ensureBathInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = 'Bath attachment';
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = bathForm?.querySelector(
                            `.bath-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    bathPreview.appendChild(wrapper);
                });
            };
            const preserveBathInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.bath-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'bath-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureBathInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.multiple = true;
                freshInput.accept = input.accept || 'image/*';
                freshInput.className = 'd-none';
                freshInput.setAttribute('data-bath-images', '');
                label.insertBefore(freshInput, label.firstChild);
                freshInput.addEventListener('change', () => {
                    preserveBathInput(freshInput);
                    appendBathPreview(freshInput);
                });
            };

            if (bathImageInput) {
                bathImageInput.addEventListener('change', () => {
                    preserveBathInput(bathImageInput);
                    appendBathPreview(bathImageInput);
                });
            }

            ensureBathScheduleDefaults();
            buildBathNote();

            if (roomSelect && bathForm) {
                const bathRoomInput = bathForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (bathRoomInput) {
                        bathRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (bathForm) {
                bathForm.addEventListener('change', (event) => {
                    const target = event.target;
                    if (target instanceof HTMLInputElement && target.matches('input[name="bath_items[]"]')) {
                        buildBathNote();
                    }
                });

                bathForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    ensureBathScheduleDefaults();
                    buildBathNote();
                    const formData = new FormData(bathForm);
                    try {
                        const response = await fetch(bathForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (bathModal) {
                            bathModal.hide();
                        }
                        bathForm.reset();
                        bathForm.action = '{{ route('baths.store') }}';
                        if (bathMethodInput) {
                            bathMethodInput.value = 'POST';
                        }
                        if (bathNoteInput) {
                            bathNoteInput.value = '';
                        }
                        if (bathNoteTextarea) {
                            bathNoteTextarea.classList.add('d-none');
                        }
                        if (bathAddNoteButton) {
                            bathAddNoteButton.classList.remove('d-none');
                        }
                        if (bathNoteExtra) {
                            bathNoteExtra.value = '';
                        }
                        if (bathPreview) {
                            bathPreview.innerHTML = '';
                        }
                        if (bathRemoveInputs) {
                            bathRemoveInputs.innerHTML = '';
                        }
                        if (bathHoursInput) {
                            bathHoursInput.value = 0;
                        }
                        if (bathMinutesInput) {
                            bathMinutesInput.value = 0;
                        }
                        ensureBathScheduleDefaults();
                        buildBathNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const observationForm = document.querySelector('[data-observation-form]');
            const observationMethodInput = document.querySelector('[data-observation-method]');
            const observationDateButton = document.querySelector('[data-observation-date]');
            const observationTimeButton = document.querySelector('[data-observation-time]');
            const observationDateInput = document.querySelector('[data-observation-date-input]');
            const observationTimeInput = document.querySelector('[data-observation-time-input]');
            const observationDescriptionInput = document.querySelector('[data-observation-description]');
            const observationPortfolioInput = document.querySelector('[data-observation-portfolio]');
            const observationNotesInput = document.querySelector('[data-observation-notes]');
            const observationStaffOnlyInput = document.querySelector('[data-observation-staff-only]');
            const observationPrivateNotesInput = document.querySelector('[data-observation-private-notes]');
            const observationImageInput = document.querySelector('[data-observation-images]');
            const observationPreview = document.querySelector('[data-observation-preview]');
            const observationRemoveInputs = document.querySelector('[data-observation-remove-inputs]');

            const ensureObservationScheduleDefaults = () => {
                const nowParts = getNurseryDateTimeParts();
                if (observationDateInput && !observationDateInput.value) {
                    observationDateInput.value = nowParts.date;
                }
                if (observationTimeInput && !observationTimeInput.value) {
                    observationTimeInput.value = nowParts.time;
                }
                if (observationDateButton && observationDateInput) {
                    observationDateButton.textContent = observationDateInput.value || 'Today';
                }
                if (observationTimeButton && observationTimeInput) {
                    observationTimeButton.textContent = formatTime(observationTimeInput.value);
                }
            };

            if (observationDateButton && observationDateInput) {
                observationDateButton.addEventListener('click', () => {
                    if (observationDateInput.showPicker) {
                        observationDateInput.showPicker();
                    } else {
                        observationDateInput.focus();
                    }
                });
                observationDateInput.addEventListener('change', ensureObservationScheduleDefaults);
            }
            if (observationTimeButton && observationTimeInput) {
                observationTimeButton.addEventListener('click', () => {
                    if (observationTimeInput.showPicker) {
                        observationTimeInput.showPicker();
                    } else {
                        observationTimeInput.focus();
                    }
                });
                observationTimeInput.addEventListener('change', ensureObservationScheduleDefaults);
            }
            ensureObservationScheduleDefaults();

            const ensureObservationInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `observation-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendObservationPreview = (input) => {
                if (!observationPreview) {
                    return;
                }
                const inputId = ensureObservationInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = 'Observation attachment';
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = observationForm?.querySelector(
                            `.observation-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    observationPreview.appendChild(wrapper);
                });
            };
            const preserveObservationInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.teething-upload-box');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.observation-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'observation-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureObservationInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.observationImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendObservationPreview(freshInput);
                    preserveObservationInput(freshInput);
                });
            };

            if (observationImageInput && observationPreview) {
                observationImageInput.addEventListener('change', () => {
                    appendObservationPreview(observationImageInput);
                    preserveObservationInput(observationImageInput);
                });
            }

            if (roomSelect && observationForm) {
                const observationRoomInput = observationForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (observationRoomInput) {
                        observationRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (observationForm) {
                observationForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(observationForm);
                    try {
                        const response = await fetch(observationForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (observationModal) {
                            observationModal.hide();
                        }
                        observationForm.reset();
                        observationForm.action = '{{ route('observations.store') }}';
                        if (observationMethodInput) {
                            observationMethodInput.value = 'POST';
                        }
                        if (observationPreview) {
                            observationPreview.innerHTML = '';
                        }
                        if (observationRemoveInputs) {
                            observationRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = observationForm.querySelector('.observation-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        ensureObservationScheduleDefaults();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const diaperTrigger = document.querySelector('[data-diaper-trigger]');
            if (diaperTrigger && diaperModalElement && window.bootstrap) {
                diaperModal = new window.bootstrap.Modal(diaperModalElement);
                diaperTrigger.addEventListener('click', () => diaperModal.show());
            }
            if (roomSelect && messageRoomInput) {
                roomSelect.addEventListener('change', () => {
                    messageRoomInput.value = roomSelect.value;
                });
            }
            if (roomSelect && bottleRoomInput) {
                roomSelect.addEventListener('change', () => {
                    bottleRoomInput.value = roomSelect.value;
                });
            }
            if (roomSelect && diaperForm) {
                const diaperRoomInput = diaperForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (diaperRoomInput) {
                        diaperRoomInput.value = roomSelect.value;
                    }
                });
            }

            const diaperDateButton = document.querySelector('[data-diaper-date]');
            const diaperTimeButton = document.querySelector('[data-diaper-time]');
            const diaperDateInput = document.querySelector('[data-diaper-date-input]');
            const diaperTimeInput = document.querySelector('[data-diaper-time-input]');
            if (diaperDateButton && diaperDateInput) {
                diaperDateButton.addEventListener('click', () => {
                    if (diaperDateInput.showPicker) {
                        diaperDateInput.showPicker();
                    } else {
                        diaperDateInput.focus();
                    }
                });
                diaperDateInput.addEventListener('change', () => {
                    diaperDateButton.textContent = diaperDateInput.value || 'Today';
                });
            }
            if (diaperTimeButton && diaperTimeInput) {
                diaperTimeButton.addEventListener('click', () => {
                    if (diaperTimeInput.showPicker) {
                        diaperTimeInput.showPicker();
                    } else {
                        diaperTimeInput.focus();
                    }
                });
                diaperTimeInput.addEventListener('change', () => {
                    diaperTimeButton.textContent = formatTime(diaperTimeInput.value);
                });
            }

            const diaperNoteInput = document.querySelector('[data-diaper-note]');
            const diaperLeakRow = document.querySelector('[data-diaper-leak]');
            const diaperQuantity = document.querySelector('[data-diaper-quantity]');
            const diaperStoolConsistency = document.querySelector('[data-diaper-stool-consistency]');
            const diaperStoolColor = document.querySelector('[data-diaper-stool-color]');
            const updateDiaperFields = () => {
                const selected = document.querySelector('input[name="diaper_type"]:checked')?.value || 'bm';
                const showQuantity = ['bm', 'bm_wet', 'wet'].includes(selected);
                const showStool = ['bm', 'bm_wet'].includes(selected);
                const showLeak = ['bm', 'bm_wet', 'wet'].includes(selected);

                if (diaperQuantity) diaperQuantity.classList.toggle('d-none', !showQuantity);
                if (diaperStoolConsistency) diaperStoolConsistency.classList.toggle('d-none', !showStool);
                if (diaperStoolColor) diaperStoolColor.classList.toggle('d-none', !showStool);
                if (diaperLeakRow) diaperLeakRow.classList.toggle('d-none', !showLeak);

                const selectedChildren = document.querySelectorAll('input[name="diaper_children[]"]:checked');
                const labelMap = {
                    bm: 'BM',
                    bm_wet: 'BM and wet',
                    wet: 'wet',
                    dry: 'dry'
                };

                if (diaperNoteInput) {
                    if (selectedChildren.length === 0) {
                        diaperNoteInput.value = `No child selected - ${labelMap[selected]} nappy`;
                    } else if (selectedChildren.length === 1) {
                        const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                                '.message-child-name')
                            ?.textContent?.trim() || 'Child';
                        diaperNoteInput.value = `${nameValue} had a ${labelMap[selected]} nappy`;
                    } else {
                        const names = Array.from(selectedChildren).map(child =>
                            child.closest('.message-child')?.querySelector('.message-child-name')
                            ?.textContent?.trim() || 'Child'
                        ).join(', ');
                        diaperNoteInput.value = `${names} had a ${labelMap[selected]} nappy`;
                    }
                }
            };

            document.querySelectorAll('input[name="diaper_type"]').forEach((input) => {
                input.addEventListener('change', updateDiaperFields);
            });
            document.querySelectorAll('input[name="diaper_children[]"]').forEach((input) => {
                input.addEventListener('change', updateDiaperFields);
            });
            updateDiaperFields();

            const sleepForm = document.querySelector('[data-sleep-form]');
            const sleepDateButton = document.querySelector('[data-sleep-date]');
            const sleepStartButton = document.querySelector('[data-sleep-start]');
            const sleepEndButton = document.querySelector('[data-sleep-end]');
            const sleepDateInput = document.querySelector('[data-sleep-date-input]');
            const sleepStartInput = document.querySelector('[data-sleep-start-input]');
            const sleepEndInput = document.querySelector('[data-sleep-end-input]');
            const sleepMethodInput = sleepForm?.querySelector('[data-sleep-method]');
            const sleepActionInput = sleepForm?.querySelector('[data-sleep-action]');
            const sleepContextDateInput = sleepForm?.querySelector('[data-sleep-context-date]');
            const sleepSubmitButton = sleepForm?.querySelector('[data-sleep-submit]');
            const sleepStatus = sleepForm?.querySelector('[data-sleep-status]');
            const sleepHoursInput = sleepForm?.querySelector('[data-sleep-hours]');
            const sleepMinutesInput = sleepForm?.querySelector('[data-sleep-minutes]');
            const sleepNoteInput = sleepForm?.querySelector('[data-sleep-note]');
            const sleepStoreUrl = '{{ route('sleeps.store') }}';
            const sleepStopUrl = '{{ route('sleeps.stopActive') }}';
            const sleepDefaultStartLabel = '9:10 PM';
            const sleepDefaultEndLabel = '9:10 PM';
            const markSleepInputAsManual = (input, isManual = true) => {
                if (input) {
                    input.dataset.userSelected = isManual ? '1' : '0';
                }
            };
            const isSleepInputManual = (input) => input?.dataset.userSelected === '1';
            const clearSleepManualSelectionFlags = () => {
                [sleepDateInput, sleepStartInput, sleepEndInput].forEach((input) => {
                    markSleepInputAsManual(input, false);
                });
            };

            const getLocalDateAndTime = (value = new Date()) => getNurseryDateTimeParts(value);
            const syncSleepContextDate = () => {
                if (sleepContextDateInput) {
                    sleepContextDateInput.value = document.querySelector('[data-home-date-input]')?.value ||
                        getNurseryTodayValue();
                }
            };

            const setSleepDateDisplay = (value, options = {}) => {
                const preserveManual = options.preserveManual === true;
                if (sleepDateInput) {
                    if (!(preserveManual && isSleepInputManual(sleepDateInput) && sleepDateInput.value)) {
                        sleepDateInput.value = value || '';
                        markSleepInputAsManual(sleepDateInput, false);
                    }
                }
                if (sleepDateButton) {
                    sleepDateButton.textContent = sleepDateInput?.value || value || 'Today';
                }
            };

            const setSleepStartDisplay = (value, options = {}) => {
                const preserveManual = options.preserveManual === true;
                if (sleepStartInput) {
                    if (!(preserveManual && isSleepInputManual(sleepStartInput) && sleepStartInput.value)) {
                        sleepStartInput.value = value || '';
                        markSleepInputAsManual(sleepStartInput, false);
                    }
                }
                if (sleepStartButton) {
                    const displayValue = sleepStartInput?.value || value || '';
                    sleepStartButton.textContent = displayValue ? formatTime(displayValue) :
                        sleepDefaultStartLabel;
                }
            };

            const setSleepEndDisplay = (value, options = {}) => {
                const preserveManual = options.preserveManual === true;
                if (sleepEndInput) {
                    if (!(preserveManual && isSleepInputManual(sleepEndInput) && sleepEndInput.value)) {
                        sleepEndInput.value = value || '';
                        markSleepInputAsManual(sleepEndInput, false);
                    }
                }
                if (sleepEndButton) {
                    const displayValue = sleepEndInput?.value || value || '';
                    sleepEndButton.textContent = displayValue ? formatTime(displayValue) :
                        sleepDefaultEndLabel;
                }
            };

            const setSleepDuration = (minutes) => {
                const safeMinutes = Math.max(0, parseInt(minutes || '0', 10) || 0);

                if (sleepHoursInput) {
                    sleepHoursInput.value = Math.floor(safeMinutes / 60);
                }
                if (sleepMinutesInput) {
                    sleepMinutesInput.value = safeMinutes % 60;
                }
            };

            const getSelectedSleepInputs = () => sleepForm ?
                Array.from(sleepForm.querySelectorAll('input[name="sleep_children[]"]:checked')) : [];

            const setSleepInputActiveState = (input, activeSleep = null) => {
                if (!input) {
                    return;
                }

                if (!activeSleep) {
                    delete input.dataset.sleepActiveId;
                    delete input.dataset.sleepActiveStartDate;
                    delete input.dataset.sleepActiveStartTime;
                    delete input.dataset.sleepActiveNote;
                    input.checked = false;
                    input.defaultChecked = false;
                    return;
                }

                input.dataset.sleepActiveId = String(activeSleep.id || '');
                input.dataset.sleepActiveStartDate = activeSleep.start_date || getNurseryTodayValue();
                input.dataset.sleepActiveStartTime = activeSleep.start_time || getNurseryDateTimeParts().time;
                input.dataset.sleepActiveNote = activeSleep.note || '';
                input.checked = false;
                input.defaultChecked = false;
            };

            const syncSubmittedSleepState = (mode, submittedInputs, data = {}) => {
                if (!Array.isArray(submittedInputs) || submittedInputs.length === 0) {
                    return;
                }

                if (mode === 'stop') {
                    submittedInputs.forEach((input) => setSleepInputActiveState(input, null));
                    return;
                }

                if (mode !== 'start') {
                    submittedInputs.forEach((input) => {
                        input.checked = false;
                        input.defaultChecked = false;
                    });
                    return;
                }

                const activeSleeps = Array.isArray(data?.active_sleeps) ? data.active_sleeps : [];
                if (activeSleeps.length === 0) {
                    submittedInputs.forEach((input) => {
                        input.checked = false;
                        input.defaultChecked = false;
                    });
                    return;
                }

                const activeSleepByChildId = new Map(activeSleeps.map((activeSleep) => [
                    String(activeSleep.child_id || ''),
                    activeSleep,
                ]));

                submittedInputs.forEach((input) => {
                    const activeSleep = activeSleepByChildId.get(String(input.value));
                    if (activeSleep) {
                        setSleepInputActiveState(input, activeSleep);
                    } else {
                        input.checked = false;
                        input.defaultChecked = false;
                    }
                });
            };

            const ensureSleepSelection = () => {
                if (!sleepForm || sleepForm.dataset.sleepContext === 'edit') {
                    return;
                }
            };

            const resetSleepNoteUi = () => {
                const hasNote = (sleepNoteInput?.value || '').trim().length > 0;

                if (sleepNoteTextarea) {
                    sleepNoteTextarea.classList.toggle('d-none', !hasNote);
                }
                if (sleepAddNoteButton) {
                    sleepAddNoteButton.classList.toggle('d-none', hasNote);
                }
            };

            const getSleepDurationBetween = (startDate, startTime, endDate, endTime) => {
                if (!startDate || !startTime || !endDate || !endTime) {
                    return 0;
                }

                const start = new Date(`${startDate}T${startTime}:00`);
                const end = new Date(`${endDate}T${endTime}:00`);

                if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime())) {
                    return 0;
                }

                return Math.max(0, Math.round((end.getTime() - start.getTime()) / 60000));
            };

            const updateSleepFormUi = () => {
                if (!sleepForm) {
                    return;
                }

                syncSleepContextDate();
                resetSleepNoteUi();

                if (sleepForm.dataset.sleepContext === 'edit') {
                    return;
                }

                const selectedInputs = getSelectedSleepInputs();
                const canStopActiveSleep = (document.querySelector('[data-home-date-input]')?.value ||
                    getNurseryTodayValue()) === getNurseryTodayValue();
                const activeInputs = canStopActiveSleep ?
                    selectedInputs.filter((input) => Boolean(input.dataset.sleepActiveId)) : [];
                const previousMode = sleepForm.dataset.sleepMode || '';

                if (sleepMethodInput) {
                    sleepMethodInput.value = 'POST';
                }

                if (!selectedInputs.length) {
                    sleepForm.action = sleepStoreUrl;
                    sleepForm.dataset.sleepMode = 'idle';
                    if (sleepActionInput) {
                        sleepActionInput.value = 'start';
                    }
                    if (sleepSubmitButton) {
                        sleepSubmitButton.disabled = true;
                        sleepSubmitButton.textContent = 'Start Sleeping';
                    }
                    if (sleepStatus) {
                        sleepStatus.textContent = 'Select at least one child.';
                    }
                    return;
                }

                if (activeInputs.length === 0) {
                    const nowParts = getLocalDateAndTime();
                    const firstName = selectedInputs[0]?.dataset.childName || 'Child';

                    sleepForm.action = sleepStoreUrl;
                    sleepForm.dataset.sleepMode = 'start';
                    if (sleepActionInput) {
                        sleepActionInput.value = 'start';
                    }
                    if (sleepSubmitButton) {
                        sleepSubmitButton.disabled = false;
                        sleepSubmitButton.textContent = 'Start Sleeping';
                    }
                    if (sleepStatus) {
                        sleepStatus.textContent = selectedInputs.length === 1 ?
                            `${firstName} is awake.` :
                            `${selectedInputs.length} selected children are awake.`;
                    }
                    if (previousMode !== 'start') {
                        setSleepDateDisplay(nowParts.date, {
                            preserveManual: true
                        });
                        setSleepStartDisplay(nowParts.time, {
                            preserveManual: true
                        });
                        if (!isSleepInputManual(sleepEndInput)) {
                            setSleepEndDisplay('');
                        }
                        setSleepDuration((sleepEndInput?.value || '') ? getSleepDurationBetween(
                            sleepDateInput?.value || nowParts.date,
                            sleepStartInput?.value || nowParts.time,
                            sleepDateInput?.value || nowParts.date,
                            sleepEndInput?.value || ''
                        ) : 0);
                        if (sleepNoteInput) {
                            sleepNoteInput.value = '';
                        }
                        resetSleepNoteUi();
                    } else {
                        if (!sleepDateInput?.value) {
                            setSleepDateDisplay(nowParts.date);
                        }
                        if (!sleepStartInput?.value) {
                            setSleepStartDisplay(nowParts.time);
                        }
                    }
                    return;
                }

                if (activeInputs.length === selectedInputs.length) {
                    const nowParts = getLocalDateAndTime();

                    sleepForm.action = sleepStopUrl;
                    sleepForm.dataset.sleepMode = 'stop';
                    if (sleepActionInput) {
                        sleepActionInput.value = 'stop';
                    }
                    if (sleepSubmitButton) {
                        sleepSubmitButton.disabled = false;
                        sleepSubmitButton.textContent = 'Stop Sleeping';
                    }

                    if (previousMode !== 'stop') {
                        setSleepDateDisplay(nowParts.date, {
                            preserveManual: true
                        });
                        setSleepEndDisplay(nowParts.time, {
                            preserveManual: true
                        });
                        setSleepDuration(0);
                    } else if (!sleepEndInput?.value) {
                        setSleepEndDisplay(nowParts.time);
                    }

                    if (selectedInputs.length === 1) {
                        const activeInput = activeInputs[0];
                        const childName = activeInput.dataset.childName || 'Child';
                        const startDate = activeInput.dataset.sleepActiveStartDate || nowParts.date;
                        const startTime = activeInput.dataset.sleepActiveStartTime || '';

                        setSleepStartDisplay(startTime);
                        if (sleepStatus) {
                            sleepStatus.textContent = startTime ?
                                `${childName} is sleeping since ${formatTime(startTime)}.` :
                                `${childName} is sleeping.`;
                        }
                        if (sleepNoteInput && !sleepNoteInput.value && activeInput.dataset.sleepActiveNote) {
                            sleepNoteInput.value = activeInput.dataset.sleepActiveNote;
                            resetSleepNoteUi();
                        }
                        setSleepDuration(getSleepDurationBetween(
                            startDate,
                            startTime,
                            sleepDateInput?.value || nowParts.date,
                            sleepEndInput?.value || nowParts.time
                        ));
                    } else {
                        setSleepStartDisplay('');
                        if (sleepStatus) {
                            sleepStatus.textContent =
                                `${selectedInputs.length} selected children are sleeping.`;
                        }
                    }

                    return;
                }

                sleepForm.action = sleepStoreUrl;
                sleepForm.dataset.sleepMode = 'mixed';
                if (sleepActionInput) {
                    sleepActionInput.value = 'mixed';
                }
                if (sleepSubmitButton) {
                    sleepSubmitButton.disabled = true;
                    sleepSubmitButton.textContent = 'Start Sleeping';
                }
                if (sleepStatus) {
                    sleepStatus.textContent = 'Select children who are all awake or all sleeping.';
                }
            };

            const resetSleepFlowContext = () => {
                if (!sleepForm) {
                    return;
                }

                sleepForm.dataset.sleepContext = 'flow';
                clearSleepManualSelectionFlags();
                sleepForm.action = sleepStoreUrl;
                if (sleepMethodInput) {
                    sleepMethodInput.value = 'POST';
                }
                if (sleepActionInput) {
                    sleepActionInput.value = 'start';
                }
                if (sleepSubmitButton) {
                    sleepSubmitButton.disabled = false;
                    sleepSubmitButton.textContent = 'Start Sleeping';
                }

                ensureSleepSelection();
                updateSleepFormUi();
            };

            const sleepAddNoteButton = document.querySelector('[data-sleep-add-note]');
            const sleepNoteTextarea = document.querySelector('[data-sleep-note-textarea]');
            if (sleepDateButton && sleepDateInput) {
                sleepDateButton.addEventListener('click', () => {
                    if (sleepDateInput.showPicker) {
                        sleepDateInput.showPicker();
                    } else {
                        sleepDateInput.focus();
                    }
                });
                sleepDateInput.addEventListener('change', () => {
                    markSleepInputAsManual(sleepDateInput, true);
                    sleepDateButton.textContent = sleepDateInput.value || 'Today';
                    updateSleepFormUi();
                });
            }
            if (sleepStartButton && sleepStartInput) {
                sleepStartButton.addEventListener('click', () => {
                    if (sleepStartInput.showPicker) {
                        sleepStartInput.showPicker();
                    } else {
                        sleepStartInput.focus();
                    }
                });
                sleepStartInput.addEventListener('change', () => {
                    markSleepInputAsManual(sleepStartInput, true);
                    sleepStartButton.textContent = sleepStartInput.value ? formatTime(sleepStartInput
                            .value) :
                        sleepDefaultStartLabel;
                    updateSleepFormUi();
                });
            }
            if (sleepEndButton && sleepEndInput) {
                sleepEndButton.addEventListener('click', () => {
                    if (sleepEndInput.showPicker) {
                        sleepEndInput.showPicker();
                    } else {
                        sleepEndInput.focus();
                    }
                });
                sleepEndInput.addEventListener('change', () => {
                    markSleepInputAsManual(sleepEndInput, true);
                    sleepEndButton.textContent = sleepEndInput.value ? formatTime(sleepEndInput.value) :
                        sleepDefaultEndLabel;
                    updateSleepFormUi();
                });
            }

            if (sleepAddNoteButton && sleepNoteTextarea) {
                sleepAddNoteButton.addEventListener('click', () => {
                    sleepAddNoteButton.classList.add('d-none');
                    sleepNoteTextarea.classList.remove('d-none');
                    const textarea = sleepNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            ensureSleepSelection();
            updateSleepFormUi();

            const activityDateButton = document.querySelector('[data-activity-date]');
            const activityStartButton = document.querySelector('[data-activity-start]');
            const activityEndButton = document.querySelector('[data-activity-end]');
            const activityDateInput = document.querySelector('[data-activity-date-input]');
            const activityStartInput = document.querySelector('[data-activity-start-input]');
            const activityEndInput = document.querySelector('[data-activity-end-input]');
            if (activityDateButton && activityDateInput) {
                activityDateButton.addEventListener('click', () => {
                    if (activityDateInput.showPicker) {
                        activityDateInput.showPicker();
                    } else {
                        activityDateInput.focus();
                    }
                });
                activityDateInput.addEventListener('change', () => {
                    activityDateButton.textContent = activityDateInput.value || 'Today';
                });
            }
            if (activityStartButton && activityStartInput) {
                activityStartButton.addEventListener('click', () => {
                    if (activityStartInput.showPicker) {
                        activityStartInput.showPicker();
                    } else {
                        activityStartInput.focus();
                    }
                });
                activityStartInput.addEventListener('change', () => {
                    activityStartButton.textContent = formatTime(activityStartInput.value);
                });
            }
            if (activityEndButton && activityEndInput) {
                activityEndButton.addEventListener('click', () => {
                    if (activityEndInput.showPicker) {
                        activityEndInput.showPicker();
                    } else {
                        activityEndInput.focus();
                    }
                });
                activityEndInput.addEventListener('change', () => {
                    activityEndButton.textContent = formatTime(activityEndInput.value);
                });
            }

            const activityNoteInput = document.querySelector('[data-activity-note]');
            const activityAddNoteButton = document.querySelector('[data-activity-add-note]');
            const activityNoteTextarea = document.querySelector('[data-activity-note-textarea]');
            if (activityAddNoteButton && activityNoteTextarea) {
                activityAddNoteButton.addEventListener('click', () => {
                    activityAddNoteButton.classList.add('d-none');
                    activityNoteTextarea.classList.remove('d-none');
                    const textarea = activityNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            const photoDateButton = document.querySelector('[data-photo-date]');
            const photoTimeButton = document.querySelector('[data-photo-time]');
            const photoDateInput = document.querySelector('[data-photo-date-input]');
            const photoTimeInput = document.querySelector('[data-photo-time-input]');
            if (photoDateButton && photoDateInput) {
                photoDateButton.addEventListener('click', () => {
                    if (photoDateInput.showPicker) {
                        photoDateInput.showPicker();
                    } else {
                        photoDateInput.focus();
                    }
                });
                photoDateInput.addEventListener('change', () => {
                    photoDateButton.textContent = photoDateInput.value || 'Today';
                });
            }
            if (photoTimeButton && photoTimeInput) {
                photoTimeButton.addEventListener('click', () => {
                    if (photoTimeInput.showPicker) {
                        photoTimeInput.showPicker();
                    } else {
                        photoTimeInput.focus();
                    }
                });
                photoTimeInput.addEventListener('change', () => {
                    photoTimeButton.textContent = formatTime(photoTimeInput.value);
                });
            }

            const diaryDateButton = document.querySelector('[data-diary-date]');
            const diaryTimeButton = document.querySelector('[data-diary-time]');
            const diaryDateInput = document.querySelector('[data-diary-date-input]');
            const diaryTimeInput = document.querySelector('[data-diary-time-input]');
            if (diaryDateButton && diaryDateInput) {
                diaryDateButton.addEventListener('click', () => {
                    if (diaryDateInput.showPicker) {
                        diaryDateInput.showPicker();
                    } else {
                        diaryDateInput.focus();
                    }
                });
                diaryDateInput.addEventListener('change', () => {
                    diaryDateButton.textContent = diaryDateInput.value || 'Today';
                });
            }
            if (diaryTimeButton && diaryTimeInput) {
                diaryTimeButton.addEventListener('click', () => {
                    if (diaryTimeInput.showPicker) {
                        diaryTimeInput.showPicker();
                    } else {
                        diaryTimeInput.focus();
                    }
                });
                diaryTimeInput.addEventListener('change', () => {
                    diaryTimeButton.textContent = formatTime(diaryTimeInput.value);
                });
            }

            const solidDateButton = document.querySelector('[data-solid-date]');
            const solidStartButton = document.querySelector('[data-solid-start]');
            const solidEndButton = document.querySelector('[data-solid-end]');
            const solidDateInput = document.querySelector('[data-solid-date-input]');
            const solidStartInput = document.querySelector('[data-solid-start-input]');
            const solidEndInput = document.querySelector('[data-solid-end-input]');
            const solidHoursInput = document.querySelector('[data-solid-hours]');
            const solidMinutesInput = document.querySelector('[data-solid-minutes]');
            const solidHoursHidden = document.querySelector('[data-solid-hours-input]');
            const solidMinutesHidden = document.querySelector('[data-solid-minutes-input]');
            const syncSolidDuration = () => {
                if (!solidHoursHidden || !solidMinutesHidden) {
                    return;
                }
                solidHoursHidden.value = solidHoursInput?.value || 0;
                solidMinutesHidden.value = solidMinutesInput?.value || 0;
            };
            if (solidDateButton && solidDateInput) {
                solidDateButton.addEventListener('click', () => {
                    if (solidDateInput.showPicker) {
                        solidDateInput.showPicker();
                    } else {
                        solidDateInput.focus();
                    }
                });
                solidDateInput.addEventListener('change', () => {
                    solidDateButton.textContent = solidDateInput.value || 'Today';
                });
            }
            if (solidStartButton && solidStartInput) {
                solidStartButton.addEventListener('click', () => {
                    if (solidStartInput.showPicker) {
                        solidStartInput.showPicker();
                    } else {
                        solidStartInput.focus();
                    }
                });
                solidStartInput.addEventListener('change', () => {
                    solidStartButton.textContent = formatTime(solidStartInput.value);
                });
            }
            if (solidEndButton && solidEndInput) {
                solidEndButton.addEventListener('click', () => {
                    if (solidEndInput.showPicker) {
                        solidEndInput.showPicker();
                    } else {
                        solidEndInput.focus();
                    }
                });
                solidEndInput.addEventListener('change', () => {
                    solidEndButton.textContent = formatTime(solidEndInput.value);
                });
            }
            if (solidHoursInput && solidMinutesInput) {
                solidHoursInput.addEventListener('input', syncSolidDuration);
                solidMinutesInput.addEventListener('input', syncSolidDuration);
                syncSolidDuration();
            }

            const pottyDateButton = document.querySelector('[data-potty-date]');
            const pottyStartButton = document.querySelector('[data-potty-start]');
            const pottyEndButton = document.querySelector('[data-potty-end]');
            const pottyDateInput = document.querySelector('[data-potty-date-input]');
            const pottyStartInput = document.querySelector('[data-potty-start-input]');
            const pottyEndInput = document.querySelector('[data-potty-end-input]');
            const pottyHoursInput = document.querySelector('[data-potty-hours]');
            const pottyMinutesInput = document.querySelector('[data-potty-minutes]');
            const pottyHoursHidden = document.querySelector('[data-potty-hours-input]');
            const pottyMinutesHidden = document.querySelector('[data-potty-minutes-input]');
            const syncPottyDuration = () => {
                if (!pottyHoursHidden || !pottyMinutesHidden) {
                    return;
                }
                pottyHoursHidden.value = pottyHoursInput?.value || 0;
                pottyMinutesHidden.value = pottyMinutesInput?.value || 0;
            };
            if (pottyDateButton && pottyDateInput) {
                pottyDateButton.addEventListener('click', () => {
                    if (pottyDateInput.showPicker) {
                        pottyDateInput.showPicker();
                    } else {
                        pottyDateInput.focus();
                    }
                });
                pottyDateInput.addEventListener('change', () => {
                    pottyDateButton.textContent = pottyDateInput.value || 'Today';
                });
            }
            if (pottyStartButton && pottyStartInput) {
                pottyStartButton.addEventListener('click', () => {
                    if (pottyStartInput.showPicker) {
                        pottyStartInput.showPicker();
                    } else {
                        pottyStartInput.focus();
                    }
                });
                pottyStartInput.addEventListener('change', () => {
                    pottyStartButton.textContent = formatTime(pottyStartInput.value);
                });
            }
            if (pottyEndButton && pottyEndInput) {
                pottyEndButton.addEventListener('click', () => {
                    if (pottyEndInput.showPicker) {
                        pottyEndInput.showPicker();
                    } else {
                        pottyEndInput.focus();
                    }
                });
                pottyEndInput.addEventListener('change', () => {
                    pottyEndButton.textContent = formatTime(pottyEndInput.value);
                });
            }
            if (pottyHoursInput && pottyMinutesInput) {
                pottyHoursInput.addEventListener('input', syncPottyDuration);
                pottyMinutesInput.addEventListener('input', syncPottyDuration);
                syncPottyDuration();
            }

            const cupDateButton = document.querySelector('[data-cup-date]');
            const cupStartButton = document.querySelector('[data-cup-start]');
            const cupEndButton = document.querySelector('[data-cup-end]');
            const cupDateInput = document.querySelector('[data-cup-date-input]');
            const cupStartInput = document.querySelector('[data-cup-start-input]');
            const cupEndInput = document.querySelector('[data-cup-end-input]');
            const cupHoursInput = document.querySelector('[data-cup-hours]');
            const cupMinutesInput = document.querySelector('[data-cup-minutes]');
            const cupHoursHidden = document.querySelector('[data-cup-hours-input]');
            const cupMinutesHidden = document.querySelector('[data-cup-minutes-input]');
            const syncCupDuration = () => {
                if (!cupHoursHidden || !cupMinutesHidden) {
                    return;
                }
                cupHoursHidden.value = cupHoursInput?.value || 0;
                cupMinutesHidden.value = cupMinutesInput?.value || 0;
            };
            if (cupDateButton && cupDateInput) {
                cupDateButton.addEventListener('click', () => {
                    if (cupDateInput.showPicker) {
                        cupDateInput.showPicker();
                    } else {
                        cupDateInput.focus();
                    }
                });
                cupDateInput.addEventListener('change', () => {
                    cupDateButton.textContent = cupDateInput.value || 'Today';
                });
            }
            if (cupStartButton && cupStartInput) {
                cupStartButton.addEventListener('click', () => {
                    if (cupStartInput.showPicker) {
                        cupStartInput.showPicker();
                    } else {
                        cupStartInput.focus();
                    }
                });
                cupStartInput.addEventListener('change', () => {
                    cupStartButton.textContent = formatTime(cupStartInput.value);
                });
            }
            if (cupEndButton && cupEndInput) {
                cupEndButton.addEventListener('click', () => {
                    if (cupEndInput.showPicker) {
                        cupEndInput.showPicker();
                    } else {
                        cupEndInput.focus();
                    }
                });
                cupEndInput.addEventListener('change', () => {
                    cupEndButton.textContent = formatTime(cupEndInput.value);
                });
            }
            if (cupHoursInput && cupMinutesInput) {
                cupHoursInput.addEventListener('input', syncCupDuration);
                cupMinutesInput.addEventListener('input', syncCupDuration);
                syncCupDuration();
            }

            const signForms = Array.from(document.querySelectorAll('[data-sign-form]'));
            const signFormByKind = new Map(signForms.map((form) => [form.dataset.signKind || 'sign_in', form]));
            const getSignModalInstance = (signKind) => signKind === 'sign_out' ? signOutModal : signInModal;
            const getSignForm = (signKind) => signFormByKind.get(signKind) || null;
            const resetSignExtraNoteState = (form) => {
                if (!form) {
                    return;
                }

                const signNoteTextarea = form.querySelector('[data-sign-note-textarea]');
                const signAddNoteButton = form.querySelector('[data-sign-add-note]');
                const extraNoteField = form.querySelector('[data-sign-note-extra]');

                if (signNoteTextarea) {
                    signNoteTextarea.classList.add('d-none');
                }
                if (signAddNoteButton) {
                    signAddNoteButton.classList.remove('d-none');
                }
                if (extraNoteField) {
                    extraNoteField.value = '';
                }
            };
            const buildSignNote = (form = null) => {
                const targetForms = form ? [form] : signForms;

                targetForms.forEach((currentSignForm) => {
                    const signNoteInput = currentSignForm.querySelector('[data-sign-note]');
                    if (signNoteInput) signNoteInput.value = resolveSignNoteValue(currentSignForm);
                    // Section 5: "Choose a child", then "Signing in: Moishi".
                    const status = currentSignForm.querySelector('[data-sign-status]');
                    if (status) {
                        const names = Array.from(currentSignForm.querySelectorAll('input[name="sign_children[]"]:checked'))
                            .map((input) => input.closest('.message-child')?.querySelector('.message-child-name')?.textContent?.trim() || 'Child');
                        const verb = (currentSignForm.dataset.signKind || 'sign_in') === 'sign_out' ? 'Signing out' : 'Signing in';
                        status.textContent = names.length ? `${verb}: ${names.join(', ')}` : 'Choose a child';
                    }
                });
            };
            const prepareSignFormForCreate = (form) => {
                if (!form) {
                    return;
                }

                form.reset();
                form.action = '{{ route('signs.store') }}';
                const methodInput = form.querySelector('[data-sign-method]');
                if (methodInput) {
                    methodInput.value = 'POST';
                }

                const roomInput = form.querySelector('input[name="room_id"]');
                if (roomInput && roomSelect) {
                    roomInput.value = roomSelect.value;
                }

                const signTypeInput = form.querySelector('input[name="sign_type"]');
                if (signTypeInput) {
                    signTypeInput.value = form.dataset.signKind || signTypeInput.defaultValue || 'sign_in';
                }

                resetSignExtraNoteState(form);
                syncEmptyDateTimePickers(form.closest('.modal') || form);
                const selectAllButton = form.querySelector('[data-sign-select-all]');
                if (selectAllButton) selectAllButton.textContent = 'Select all';
                buildSignNote(form);
            };
          const openSignModal = async (signKind, preselectChildId = null) => {
    const modalInstance = getSignModalInstance(signKind);
    const signForm = getSignForm(signKind);
    if (!modalInstance || !signForm) {
        return;
    }

    const scopedChildId = String(preselectChildId || '').trim();
    const modalElement = signForm.closest('.modal');
    if (scopedChildId) {
        signForm.dataset.scopedChildId = scopedChildId;
        signForm.dataset.scopedChildAction = signKind;
        if (modalElement) {
            modalElement.dataset.scopedChildId = scopedChildId;
            modalElement.dataset.scopedChildAction = signKind;
        }
    } else {
        delete signForm.dataset.scopedChildId;
        delete signForm.dataset.scopedChildAction;
        if (modalElement) {
            delete modalElement.dataset.scopedChildId;
            delete modalElement.dataset.scopedChildAction;
        }
    }

    prepareSignFormForCreate(signForm);

    // A child-specific sign-in/out opened from the details panel should be
    // immediate; the sign form already contains the real child list.
    if (scopedChildId) {
        let selected = selectChildInForm(
            `[data-sign-form][data-sign-kind="${signKind}"]`,
            scopedChildId,
            signKind
        );

        if (!selected) {
            await refreshChildrenForRoom(true);
            prepareSignFormForCreate(signForm);
            selected = selectChildInForm(
                `[data-sign-form][data-sign-kind="${signKind}"]`,
                scopedChildId,
                signKind
            );
        }

        if (!selected) {
            return;
        }
    } else {
        // General sign actions still refresh attendance availability first.
        await refreshChildrenForRoom(true);
        prepareSignFormForCreate(signForm);
    }

    modalInstance.show();
};

            // signForms.forEach((signForm) => {
            //     const signDateButton = signForm.querySelector('[data-sign-date]');
            //     const signTimeButton = signForm.querySelector('[data-sign-time]');
            //     const signDateInput = signForm.querySelector('[data-sign-date-input]');
            //     const signTimeInput = signForm.querySelector('[data-sign-time-input]');
            //     const signAddNoteButton = signForm.querySelector('[data-sign-add-note]');
            //     const signNoteTextarea = signForm.querySelector('[data-sign-note-textarea]');

            //     if (signDateButton && signDateInput) {
            //         signDateButton.addEventListener('click', () => {
            //             if (signDateInput.showPicker) {
            //                 signDateInput.showPicker();
            //             } else {
            //                 signDateInput.focus();
            //             }
            //         });
            //         signDateInput.addEventListener('change', () => {
            //             signDateButton.textContent = formatNurseryTodayLabel(signDateInput.value);
            //         });
            //     }

            //     if (signTimeButton && signTimeInput) {
            //         signTimeButton.addEventListener('click', () => {
            //             if (signTimeInput.showPicker) {
            //                 signTimeInput.showPicker();
            //             } else {
            //                 signTimeInput.focus();
            //             }
            //         });
            //         signTimeInput.addEventListener('change', () => {
            //             signTimeButton.textContent = formatTime(signTimeInput.value);
            //         });
            //     }

            //     if (signAddNoteButton && signNoteTextarea) {
            //         signAddNoteButton.addEventListener('click', () => {
            //             signAddNoteButton.classList.add('d-none');
            //             signNoteTextarea.classList.remove('d-none');
            //             const textarea = signNoteTextarea.querySelector('textarea');
            //             if (textarea) {
            //                 textarea.focus();
            //             }
            //         });
            //     }

            //     if (roomSelect) {
            //         const signRoomInput = signForm.querySelector('input[name="room_id"]');
            //         roomSelect.addEventListener('change', () => {
            //             if (signRoomInput) {
            //                 signRoomInput.value = roomSelect.value;
            //             }
            //         });
            //     }

            //     signForm.addEventListener('submit', async (event) => {
            //         event.preventDefault();
            //         const formData = new FormData(signForm);
            //         try {
            //             const response = await fetch(signForm.action, {
            //                 method: signForm.querySelector('[data-sign-method]')
            //                     ?.value ===
            //                     'PUT' ? 'POST' : 'POST',
            //                 headers: {
            //                     'X-Requested-With': 'XMLHttpRequest',
            //                     'X-CSRF-TOKEN': document.querySelector(
            //                             'meta[name="csrf-token"]')?.getAttribute(
            //                             'content') ||
            //                         '',
            //                     'Accept': 'application/json',
            //                 },
            //                 body: formData,
            //             });
            //             if (!response.ok) {
            //                 return;
            //             }

            //             getSignModalInstance(signForm.dataset.signKind || 'sign_in')?.hide();
            //             prepareSignFormForCreate(signForm);
            //             refreshFeed();
            //         } catch (error) {
            //             // No-op on failure.
            //         }
            //     });
            // });

            // start 

//             signForms.forEach((signForm) => {
//     const signDateButton = signForm.querySelector('[data-sign-date]');
//     const signTimeButton = signForm.querySelector('[data-sign-time]');
//     const signDateInput = signForm.querySelector('[data-sign-date-input]');
//     const signTimeInput = signForm.querySelector('[data-sign-time-input]');
//     const signAddNoteButton = signForm.querySelector('[data-sign-add-note]');
//     const signNoteTextarea = signForm.querySelector('[data-sign-note-textarea]');

//     if (signDateButton && signDateInput) {
//         signDateButton.addEventListener('click', () => {
//             if (signDateInput.showPicker) {
//                 signDateInput.showPicker();
//             } else {
//                 signDateInput.focus();
//             }
//         });
//         signDateInput.addEventListener('change', () => {
//             signDateButton.textContent = formatNurseryTodayLabel(signDateInput.value);
//         });
//     }

//     if (signTimeButton && signTimeInput) {
//         signTimeButton.addEventListener('click', () => {
//             if (signTimeInput.showPicker) {
//                 signTimeInput.showPicker();
//             } else {
//                 signTimeInput.focus();
//             }
//         });
//         signTimeInput.addEventListener('change', () => {
//             signTimeButton.textContent = formatTime(signTimeInput.value);
//         });
//     }

//     if (signAddNoteButton && signNoteTextarea) {
//         signAddNoteButton.addEventListener('click', () => {
//             signAddNoteButton.classList.add('d-none');
//             signNoteTextarea.classList.remove('d-none');
//             const textarea = signNoteTextarea.querySelector('textarea');
//             if (textarea) {
//                 textarea.focus();
//             }
//         });
//     }

//     if (roomSelect) {
//         const signRoomInput = signForm.querySelector('input[name="room_id"]');
//         roomSelect.addEventListener('change', () => {
//             if (signRoomInput) {
//                 signRoomInput.value = roomSelect.value;
//             }
//         });
//     }

//     // UPDATED: Better sign form submission handler
//     signForm.addEventListener('submit', async (event) => {
//         event.preventDefault();
        
//         // Disable submit button to prevent double submission
//         const submitBtn = signForm.querySelector('button[type="submit"]');
//         const originalText = submitBtn?.textContent;
//         if (submitBtn) {
//             submitBtn.disabled = true;
//             submitBtn.textContent = 'Processing...';
//         }
        
//         const formData = new FormData(signForm);
//         try {
//             const response = await fetch(signForm.action, {
//                 method: 'POST',
//                 headers: {
//                     'X-Requested-With': 'XMLHttpRequest',
//                     'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
//                     'Accept': 'application/json',
//                 },
//                 body: formData,
//             });
            
//             if (!response.ok) {
//                 if (submitBtn) {
//                     submitBtn.disabled = false;
//                     submitBtn.textContent = originalText;
//                 }
//                 return;
//             }

//             const modalInstance = getSignModalInstance(signForm.dataset.signKind || 'sign_in');
//             if (modalInstance) {
//                 modalInstance.hide();
//             }
            
//             // CRITICAL: Refresh children data immediately after sign operation
//             await refreshChildrenForRoom(false);
            
//             prepareSignFormForCreate(signForm);
//             refreshFeed();
//         } catch (error) {
//             console.error('Sign operation error:', error);
//         } finally {
//             if (submitBtn && document.body.contains(submitBtn)) {
//                 submitBtn.disabled = false;
//                 submitBtn.textContent = originalText;
//             }
//         }
//     });
// });


// FIXED: Better sign form submission handler with proper modal close
// Section 5: "Moishi signed in at 1:44 PM" with Undo after saving.
const showSignUndoToast = (saved) => {
    if (!saved?.id || !saved?.summary) return;
    document.querySelector('[data-sign-undo-toast]')?.remove();
    const toast = document.createElement('div');
    toast.className = 'sign-undo-toast';
    toast.setAttribute('data-sign-undo-toast', '');
    toast.setAttribute('role', 'status');
    const text = document.createElement('span');
    text.textContent = saved.summary;
    const undo = document.createElement('button');
    undo.type = 'button';
    undo.className = 'btn btn-outline-light btn-sm';
    undo.textContent = 'Undo';
    toast.append(text, undo);
    document.body.appendChild(toast);
    const timer = window.setTimeout(() => toast.remove(), 8000);
    undo.addEventListener('click', async () => {
        window.clearTimeout(timer);
        undo.disabled = true;
        try {
            const res = await fetch(`{{ url('/signs') }}/${saved.id}`, {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Accept': 'application/json',
                },
            });
            text.textContent = res.ok ? 'Undone.' : 'Could not undo.';
            undo.remove();
            await refreshChildrenForRoom(false);
            await refreshFeed(1);
        } catch (e) {
            text.textContent = 'Could not undo.';
        }
        window.setTimeout(() => toast.remove(), 2500);
    });
};

document.addEventListener('click', (event) => {
    const selectAll = event.target.closest('[data-sign-select-all]');
    if (!selectAll) return;
    const form = selectAll.closest('[data-sign-form]');
    const inputs = Array.from(form?.querySelectorAll('input[name="sign_children[]"]') || []);
    const allOn = inputs.length > 0 && inputs.every((input) => input.checked);
    inputs.forEach((input) => { input.checked = !allOn; });
    selectAll.textContent = allOn ? 'Select all' : 'Clear';
    buildSignNote(form);
});

signForms.forEach((signForm) => {
    const signDateButton = signForm.querySelector('[data-sign-date]');
    const signTimeButton = signForm.querySelector('[data-sign-time]');
    const signDateInput = signForm.querySelector('[data-sign-date-input]');
    const signTimeInput = signForm.querySelector('[data-sign-time-input]');
    const signAddNoteButton = signForm.querySelector('[data-sign-add-note]');
    const signNoteTextarea = signForm.querySelector('[data-sign-note-textarea]');

    if (signDateButton && signDateInput) {
        signDateButton.addEventListener('click', () => {
            if (signDateInput.showPicker) {
                signDateInput.showPicker();
            } else {
                signDateInput.focus();
            }
        });
        signDateInput.addEventListener('change', () => {
            signDateButton.textContent = formatNurseryTodayLabel(signDateInput.value);
        });
    }

    if (signTimeButton && signTimeInput) {
        signTimeButton.addEventListener('click', () => {
            if (signTimeInput.showPicker) {
                signTimeInput.showPicker();
            } else {
                signTimeInput.focus();
            }
        });
        signTimeInput.addEventListener('change', () => {
            signTimeButton.textContent = formatTime(signTimeInput.value);
        });
    }

    if (signAddNoteButton && signNoteTextarea) {
        signAddNoteButton.addEventListener('click', () => {
            signAddNoteButton.classList.add('d-none');
            signNoteTextarea.classList.remove('d-none');
            const textarea = signNoteTextarea.querySelector('textarea');
            if (textarea) textarea.focus();
        });
    }

    if (roomSelect) {
        const signRoomInput = signForm.querySelector('input[name="room_id"]');
        roomSelect.addEventListener('change', () => {
            if (signRoomInput) {
                signRoomInput.value = roomSelect.value;
            }
        });
    }

    // ✅ FIXED SUBMIT HANDLER
    signForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const submitBtn = signForm.querySelector('button[type="submit"]');
        const originalText = submitBtn?.textContent;

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';
        }

        const formData = new FormData(signForm);

        try {
            const response = await fetch(signForm.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Accept': 'application/json',
                },
                body: formData,
            });

            if (!response.ok) {
                throw new Error('Request failed');
            }
            const saved = await response.json().catch(() => ({}));

            // ✅ FIX: Proper Bootstrap modal close
            const modalEl = signForm.closest('.modal');
            const modalInstance = bootstrap.Modal.getInstance(modalEl);

            if (modalInstance) {
                modalInstance.hide();
            }

            // ✅ Refresh data
            await refreshChildrenForRoom(false);
            prepareSignFormForCreate(signForm);
            await refreshFeed(1);
            showSignUndoToast(saved);

        } catch (error) {
            console.error('Sign operation error:', error);
        } finally {
            if (submitBtn && document.body.contains(submitBtn)) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        }
    });
});


// =================== 

            [signInModalElement, signOutModalElement].forEach((modalElement) => {
                if (!modalElement) {
                    return;
                }

                modalElement.addEventListener('hidden.bs.modal', () => {
                    prepareSignFormForCreate(modalElement.querySelector('[data-sign-form]'));
                });
            });

            [signInModalElement, signOutModalElement].forEach((modalElement) => {
    if (!modalElement) {
        return;
    }

    modalElement.addEventListener('hidden.bs.modal', async () => {
        prepareSignFormForCreate(modalElement.querySelector('[data-sign-form]'));
        // Refresh children when sign modal closes (in case something changed)
        await refreshChildrenForRoom(false);
    });
});

            buildSignNote();

            const photoForm = document.querySelector('[data-photo-form]');
            const photoInput = document.querySelector('[data-photo-images]');
            const photoPreview = document.querySelector('[data-photo-preview]');
            const photoRemoveInputs = document.querySelector('[data-photo-remove-inputs]');
            const ensurePhotoInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `photo-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendPhotoPreview = (input) => {
                if (!photoPreview) {
                    return;
                }
                const inputId = ensurePhotoInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = photoForm?.querySelector(
                            `.photo-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    photoPreview.appendChild(wrapper);
                });
            };
            const preservePhotoInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.photo-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'photo-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensurePhotoInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.photoImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendPhotoPreview(freshInput);
                    preservePhotoInput(freshInput);
                });
            };
            if (photoInput) {
                photoInput.addEventListener('change', () => {
                    appendPhotoPreview(photoInput);
                    preservePhotoInput(photoInput);
                });
            }

            if (roomSelect && photoForm) {
                const photoRoomInput = photoForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (photoRoomInput) {
                        photoRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (photoForm) {
                photoForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(photoForm);
                    try {
                        const response = await fetch(photoForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (photoModal) {
                            photoModal.hide();
                        }
                        photoForm.reset();
                        const methodInput = photoForm.querySelector('[data-photo-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        photoForm.action = '{{ route('photos.store') }}';
                        if (photoPreview) {
                            photoPreview.innerHTML = '';
                        }
                        if (photoRemoveInputs) {
                            photoRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = photoForm.querySelector('.photo-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const diaryForm = document.querySelector('[data-diary-form]');
            const diaryInput = document.querySelector('[data-diary-images]');
            const diaryPreview = document.querySelector('[data-diary-preview]');
            const diaryRemoveInputs = document.querySelector('[data-diary-remove-inputs]');
            const ensureDiaryInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `diary-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendDiaryPreview = (input) => {
                if (!diaryPreview) {
                    return;
                }
                const inputId = ensureDiaryInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = diaryForm?.querySelector(
                            `.diary-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    diaryPreview.appendChild(wrapper);
                });
            };
            const preserveDiaryInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.diary-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'diary-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureDiaryInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.diaryImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendDiaryPreview(freshInput);
                    preserveDiaryInput(freshInput);
                });
            };
            if (diaryInput) {
                diaryInput.addEventListener('change', () => {
                    appendDiaryPreview(diaryInput);
                    preserveDiaryInput(diaryInput);
                });
            }

            if (roomSelect && diaryForm) {
                const diaryRoomInput = diaryForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (diaryRoomInput) {
                        diaryRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (diaryForm) {
                diaryForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(diaryForm);
                    try {
                        const response = await fetch(diaryForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (diaryModal) {
                            diaryModal.hide();
                        }
                        diaryForm.reset();
                        const methodInput = diaryForm.querySelector('[data-diary-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        diaryForm.action = '{{ route('diaries.store') }}';
                        if (diaryPreview) {
                            diaryPreview.innerHTML = '';
                        }
                        if (diaryRemoveInputs) {
                            diaryRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = diaryForm.querySelector('.diary-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const solidForm = document.querySelector('[data-solid-form]');
            const solidInput = document.querySelector('[data-solid-images]');
            const solidPreview = document.querySelector('[data-solid-preview]');
            const solidRemoveInputs = document.querySelector('[data-solid-remove-inputs]');
            const solidNoteInput = document.querySelector('[data-solid-note]');
            const solidFoodItemInput = document.querySelector('[data-solid-food-item]');
            const solidAddNoteButton = document.querySelector('[data-solid-add-note]');
            const solidNoteTextarea = document.querySelector('[data-solid-note-textarea]');
            const ensureSolidInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `solid-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendSolidPreview = (input) => {
                if (!solidPreview) {
                    return;
                }
                const inputId = ensureSolidInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = solidForm?.querySelector(
                            `.solid-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    solidPreview.appendChild(wrapper);
                });
            };
            const preserveSolidInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.solid-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'solid-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureSolidInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.solidImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendSolidPreview(freshInput);
                    preserveSolidInput(freshInput);
                });
            };
            if (solidInput) {
                solidInput.addEventListener('change', () => {
                    appendSolidPreview(solidInput);
                    preserveSolidInput(solidInput);
                });
            }
            if (solidAddNoteButton && solidNoteTextarea) {
                solidAddNoteButton.addEventListener('click', () => {
                    solidAddNoteButton.classList.add('d-none');
                    solidNoteTextarea.classList.remove('d-none');
                    const textarea = solidNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            const buildSolidNote = () => {
                if (!solidNoteInput) return;

                const selectedChildren = document.querySelectorAll('input[name="solid_children[]"]:checked');
                const checked = document.querySelector('input[name="solid_type"]:checked');
                const labelText = checked?.closest('label')?.querySelector('.form-check-label')?.textContent
                    ?.trim() || 'Food';
                const template = checked?.getAttribute('data-solid-message') || `<name> ate ${labelText}`;

                let namePart = '';
                let hisHer = 'his/her';

                if (selectedChildren.length === 0) {
                    namePart = 'No child';
                } else if (selectedChildren.length === 1) {
                    namePart = selectedChildren[0].closest('.message-child')?.querySelector(
                        '.message-child-name')?.textContent?.trim() || '<name>';
                    const gender = (selectedChildren[0].getAttribute('data-child-gender') || '').toLowerCase();
                    if (gender.includes('female') || gender === 'f' || gender === 'girl') {
                        hisHer = 'her';
                    } else if (gender.includes('male') || gender === 'm' || gender === 'boy') {
                        hisHer = 'his';
                    }
                } else {
                    const names = Array.from(selectedChildren).map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    namePart = names;
                    hisHer = 'their';
                }

                const foodItem = solidFoodItemInput?.value?.trim() || '';
                const foodVerb = checked?.value === 'refused_food' ? 'refused' : 'ate';
                const me = (document.querySelector('meta[name="user-name"]')?.getAttribute('content') || '')
                    .trim();
                const msg = foodItem ? `${namePart} ${foodVerb} ${foodItem}` : template
                    .replaceAll('<name>', namePart)
                    .replaceAll('<his>', hisHer)
                    .replaceAll('<me>', me || '<me>');
                solidNoteInput.value = msg;
            };
            document.querySelectorAll('input[name="solid_children[]"]').forEach((input) => {
                input.addEventListener('change', buildSolidNote);
            });
            document.querySelectorAll('input[name="solid_type"]').forEach((input) => {
                input.addEventListener('change', buildSolidNote);
            });
            solidFoodItemInput?.addEventListener('input', buildSolidNote);
            buildSolidNote();

            if (roomSelect && solidForm) {
                const solidRoomInput = solidForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (solidRoomInput) {
                        solidRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (solidForm) {
                solidForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    syncSolidDuration();
                    const formData = new FormData(solidForm);
                    try {
                        const response = await fetch(solidForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (solidModal) {
                            solidModal.hide();
                        }
                        solidForm.reset();
                        const methodInput = solidForm.querySelector('[data-solid-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        solidForm.action = '{{ route('solids.store') }}';
                        if (solidPreview) {
                            solidPreview.innerHTML = '';
                        }
                        if (solidRemoveInputs) {
                            solidRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = solidForm.querySelector('.solid-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (solidNoteTextarea) {
                            solidNoteTextarea.classList.add('d-none');
                        }
                        if (solidAddNoteButton) {
                            solidAddNoteButton.classList.remove('d-none');
                        }
                        buildSolidNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const pottyForm = document.querySelector('[data-potty-form]');
            const pottyInput = document.querySelector('[data-potty-images]');
            const pottyPreview = document.querySelector('[data-potty-preview]');
            const pottyRemoveInputs = document.querySelector('[data-potty-remove-inputs]');
            const pottyNoteInput = document.querySelector('[data-potty-note]');
            const pottyAddNoteButton = document.querySelector('[data-potty-add-note]');
            const pottyNoteTextarea = document.querySelector('[data-potty-note-textarea]');
            const ensurePottyInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `potty-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendPottyPreview = (input) => {
                if (!pottyPreview) {
                    return;
                }
                const inputId = ensurePottyInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = pottyForm?.querySelector(
                            `.potty-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    pottyPreview.appendChild(wrapper);
                });
            };
            const preservePottyInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.potty-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'potty-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensurePottyInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.pottyImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendPottyPreview(freshInput);
                    preservePottyInput(freshInput);
                });
            };
            if (pottyInput) {
                pottyInput.addEventListener('change', () => {
                    appendPottyPreview(pottyInput);
                    preservePottyInput(pottyInput);
                });
            }
            if (pottyAddNoteButton && pottyNoteTextarea) {
                pottyAddNoteButton.addEventListener('click', () => {
                    pottyAddNoteButton.classList.add('d-none');
                    pottyNoteTextarea.classList.remove('d-none');
                    const textarea = pottyNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            const buildPottyNote = () => {
                if (!pottyNoteInput) return;

                const selectedChildren = document.querySelectorAll('input[name="potty_children[]"]:checked');

                if (selectedChildren.length === 0) {
                    pottyNoteInput.value = 'No child selected: Potty';
                } else if (selectedChildren.length === 1) {
                    const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                            '.message-child-name')
                        ?.textContent?.trim() || 'Child';
                    pottyNoteInput.value = `${nameValue}: Potty`;
                } else {
                    const names = Array.from(selectedChildren).map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    pottyNoteInput.value = `${names}: Potty`;
                }
            };
            document.querySelectorAll('input[name="potty_children[]"]').forEach((input) => {
                input.addEventListener('change', buildPottyNote);
            });
            buildPottyNote();

            if (roomSelect && pottyForm) {
                const pottyRoomInput = pottyForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (pottyRoomInput) {
                        pottyRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (pottyForm) {
                pottyForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    syncPottyDuration();
                    const formData = new FormData(pottyForm);
                    try {
                        const response = await fetch(pottyForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (pottyModal) {
                            pottyModal.hide();
                        }
                        pottyForm.reset();
                        const methodInput = pottyForm.querySelector('[data-potty-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        pottyForm.action = '{{ route('potties.store') }}';
                        if (pottyPreview) {
                            pottyPreview.innerHTML = '';
                        }
                        if (pottyRemoveInputs) {
                            pottyRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = pottyForm.querySelector('.potty-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (pottyNoteTextarea) {
                            pottyNoteTextarea.classList.add('d-none');
                        }
                        if (pottyAddNoteButton) {
                            pottyAddNoteButton.classList.remove('d-none');
                        }
                        buildPottyNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const cupForm = document.querySelector('[data-cup-form]');
            const cupInput = document.querySelector('[data-cup-images]');
            const cupPreview = document.querySelector('[data-cup-preview]');
            const cupRemoveInputs = document.querySelector('[data-cup-remove-inputs]');
            const cupNoteInput = document.querySelector('[data-cup-note]');
            const cupAddNoteButton = document.querySelector('[data-cup-add-note]');
            const cupNoteTextarea = document.querySelector('[data-cup-note-textarea]');
            const ensureCupInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `cup-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendCupPreview = (input) => {
                if (!cupPreview) {
                    return;
                }
                const inputId = ensureCupInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = cupForm?.querySelector(
                            `.cup-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    cupPreview.appendChild(wrapper);
                });
            };
            const preserveCupInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.cup-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'cup-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureCupInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.cupImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendCupPreview(freshInput);
                    preserveCupInput(freshInput);
                });
            };
            if (cupInput) {
                cupInput.addEventListener('change', () => {
                    appendCupPreview(cupInput);
                    preserveCupInput(cupInput);
                });
            }
            if (cupAddNoteButton && cupNoteTextarea) {
                cupAddNoteButton.addEventListener('click', () => {
                    cupAddNoteButton.classList.add('d-none');
                    cupNoteTextarea.classList.remove('d-none');
                    const textarea = cupNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            const buildCupNote = () => {
                if (!cupNoteInput) return;

                const selectedChildren = document.querySelectorAll('input[name="cup_children[]"]:checked');
                const selectedCup = document.querySelector('input[name="cup_type"]:checked');
                const cupValue = selectedCup?.value || 'milk';
                const cupLabel = (selectedCup?.getAttribute('data-cup-label') || '').trim();
                const qty = document.querySelector('[data-cup-quantity]')?.value || '';
                const unit = document.querySelector('[data-cup-unit]')?.value || 'oz';

                const labelMap = {
                    milk: 'milk',
                    water: 'water',
                    juice: 'juice'
                };
                const quantityLabel = qty ? ` ${qty} ${unit}` : '';
                const drinkLabel = cupLabel || labelMap[cupValue] || cupValue || 'milk';

                if (selectedChildren.length === 0) {
                    cupNoteInput.value = `No child selected - drank${quantityLabel} of ${drinkLabel}`;
                } else if (selectedChildren.length === 1) {
                    const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                            '.message-child-name')
                        ?.textContent?.trim() || 'Child';
                    cupNoteInput.value = `${nameValue} drank${quantityLabel} of ${drinkLabel}`;
                } else {
                    const names = Array.from(selectedChildren).map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    cupNoteInput.value = `${names} drank${quantityLabel} of ${drinkLabel}`;
                }
            };
            document.querySelectorAll('input[name="cup_children[]"]').forEach((input) => {
                input.addEventListener('change', buildCupNote);
            });
            document.querySelectorAll('input[name="cup_type"]').forEach((input) => {
                input.addEventListener('change', buildCupNote);
            });
            document.querySelectorAll('[data-cup-quantity], [data-cup-unit]').forEach((input) => {
                input.addEventListener('input', buildCupNote);
            });
            buildCupNote();

            if (roomSelect && cupForm) {
                const cupRoomInput = cupForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (cupRoomInput) {
                        cupRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (cupForm) {
                cupForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    syncCupDuration();
                    const formData = new FormData(cupForm);
                    try {
                        const response = await fetch(cupForm.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (cupModal) {
                            cupModal.hide();
                        }
                        cupForm.reset();
                        const methodInput = cupForm.querySelector('[data-cup-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        cupForm.action = '{{ route('cups.store') }}';
                        if (cupPreview) {
                            cupPreview.innerHTML = '';
                        }
                        if (cupRemoveInputs) {
                            cupRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = cupForm.querySelector('.cup-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (cupNoteTextarea) {
                            cupNoteTextarea.classList.add('d-none');
                        }
                        if (cupAddNoteButton) {
                            cupAddNoteButton.classList.remove('d-none');
                        }
                        buildCupNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const activityInput = document.querySelector('[data-activity-images]');
            const activityPreview = document.querySelector('[data-activity-preview]');
            const activityRemoveInputs = document.querySelector('[data-activity-remove-inputs]');
            const ensureActivityInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `activity-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendActivityPreview = (input) => {
                if (!activityPreview) {
                    return;
                }
                const inputId = ensureActivityInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = activityForm?.querySelector(
                            `.activity-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    activityPreview.appendChild(wrapper);
                });
            };
            const preserveActivityInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.activity-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'activity-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureActivityInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.activityImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendActivityPreview(freshInput);
                    preserveActivityInput(freshInput);
                });
            };
            if (activityInput && activityPreview) {
                activityInput.addEventListener('change', () => {
                    appendActivityPreview(activityInput);
                    preserveActivityInput(activityInput);
                });
            }

            const activityForm = document.querySelector('[data-activity-form]');
            if (roomSelect && activityForm) {
                const activityRoomInput = activityForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (activityRoomInput) {
                        activityRoomInput.value = roomSelect.value;
                    }
                });
            }

            const buildActivityNote = () => {
                if (!activityNoteInput) return;

                const selectedChildren = document.querySelectorAll('input[name="activity_children[]"]:checked');
                const checked = document.querySelector('input[name="activity_type"]:checked');
                const activityLabel = checked?.closest('label')?.querySelector('.form-check-label')?.textContent
                    ?.trim() || 'playing';

                if (selectedChildren.length === 0) {
                    activityNoteInput.value = `No child selected - ${activityLabel.toLowerCase()}`;
                } else if (selectedChildren.length === 1) {
                    const nameValue = selectedChildren[0].closest('.message-child')?.querySelector(
                            '.message-child-name')
                        ?.textContent?.trim() || 'Child';
                    activityNoteInput.value = `${nameValue} is ${activityLabel.toLowerCase()}`;
                } else {
                    const names = Array.from(selectedChildren).map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    activityNoteInput.value = `${names} are ${activityLabel.toLowerCase()}`;
                }
            };
            document.querySelectorAll('input[name="activity_children[]"]').forEach((input) => {
                input.addEventListener('change', buildActivityNote);
            });
            document.querySelectorAll('input[name="activity_type"]').forEach((input) => {
                input.addEventListener('change', buildActivityNote);
            });
            buildActivityNote();

            if (activityForm) {
                activityForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(activityForm);
                    try {
                        const response = await fetch(activityForm.action, {
                            method: activityForm.querySelector('[data-activity-method]')
                                ?.value === 'PUT' ? 'POST' : 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (activityModal) {
                            activityModal.hide();
                        }
                        activityForm.reset();
                        const methodInput = activityForm.querySelector('[data-activity-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        activityForm.action = '{{ route('activities.store') }}';
                        if (activityPreview) {
                            activityPreview.innerHTML = '';
                        }
                        if (activityRemoveInputs) {
                            activityRemoveInputs.innerHTML = '';
                        }
                        if (activityNoteTextarea) {
                            activityNoteTextarea.classList.add('d-none');
                        }
                        if (activityAddNoteButton) {
                            activityAddNoteButton.classList.remove('d-none');
                        }
                        buildActivityNote();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            if (roomSelect && sleepForm) {
                const sleepRoomInput = sleepForm.querySelector('input[name="room_id"]');
                roomSelect.addEventListener('change', () => {
                    if (sleepRoomInput) {
                        sleepRoomInput.value = roomSelect.value;
                    }
                });
            }

            if (sleepForm) {
                sleepForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(sleepForm);
                    const submittedSleepMode = sleepForm.dataset.sleepMode || sleepActionInput?.value || 'start';
                    const submittedSleepInputs = getSelectedSleepInputs();
                    try {
                        const response = await fetch(sleepForm.action, {
                            method: sleepMethodInput?.value === 'PUT' ? 'POST' : 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        const data = await response.json().catch(() => ({}));
                        syncSubmittedSleepState(submittedSleepMode, submittedSleepInputs, data);
                        updateSleepFormUi();
                        await refreshChildrenForRoom();
                        resetSleepFlowContext();
                        if (sleepModal) {
                            sleepModal.hide();
                        }
                        await refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const diaperInput = document.querySelector('[data-diaper-images]');
            const diaperPreview = document.querySelector('[data-diaper-preview]');
            const diaperRemoveInputs = document.querySelector('[data-diaper-remove-inputs]');
            const ensureDiaperInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `diaper-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };
            const appendDiaperPreview = (input) => {
                if (!diaperPreview) {
                    return;
                }
                const inputId = ensureDiaperInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = diaperForm?.querySelector(
                            `.diaper-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    diaperPreview.appendChild(wrapper);
                });
            };
            const preserveDiaperInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.diaper-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'diaper-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureDiaperInputId(input);
                input.setAttribute('data-input-id', input.dataset.inputId);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.diaperImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendDiaperPreview(freshInput);
                    preserveDiaperInput(freshInput);
                });
            };
            if (diaperInput && diaperPreview) {
                diaperInput.addEventListener('change', () => {
                    appendDiaperPreview(diaperInput);
                    preserveDiaperInput(diaperInput);
                });
            }

            if (diaperForm) {
                diaperForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const formData = new FormData(diaperForm);
                    try {
                        const response = await fetch(diaperForm.action, {
                            method: diaperForm.querySelector('[data-diaper-method]')?.value ===
                                'PUT' ? 'POST' : 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (diaperModal) {
                            diaperModal.hide();
                        }
                        diaperForm.reset();
                        if (diaperPreview) {
                            diaperPreview.innerHTML = '';
                        }
                        if (diaperRemoveInputs) {
                            diaperRemoveInputs.innerHTML = '';
                        }
                        const methodInput = diaperForm.querySelector('[data-diaper-method]');
                        if (methodInput) {
                            methodInput.value = 'POST';
                        }
                        diaperForm.action = '{{ route('diapers.store') }}';
                        updateDiaperFields();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const diaperAddNoteButton = document.querySelector('[data-diaper-add-note]');
            const diaperNoteTextarea = document.querySelector('[data-diaper-note-textarea]');
            if (diaperAddNoteButton && diaperNoteTextarea) {
                diaperAddNoteButton.addEventListener('click', () => {
                    diaperAddNoteButton.classList.add('d-none');
                    diaperNoteTextarea.classList.remove('d-none');
                    const textarea = diaperNoteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            let currentFeedPage = 1;
            const refreshFeed = async (page = null) => {
                if (!feedContainer) {
                    return;
                }
                if (page !== null) {
                    currentFeedPage = page;
                }
                const roomId = roomSelect ? roomSelect.value : '';
                const selectedDate = homeDateInput ? homeDateInput.value : '';
                const url = new URL(@json(route('home.feed')));
                if (roomId) {
                    url.searchParams.set('room_id', roomId);
                }
                if (selectedDate) {
                    url.searchParams.set('date', selectedDate);
                }
                url.searchParams.set('page', String(currentFeedPage || 1));
                try {
                    const response = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!response.ok) {
                        return;
                    }
                    const contentType = response.headers.get('content-type') || '';
                    if (contentType.includes('application/json')) {
                        const data = await response.json();
                        if (data?.html) {
                            feedContainer.innerHTML = data.html;
                        }
                        if (data?.quick_actions_html) {
                            const quickActions = document.getElementById('quickActions');
                            if (quickActions) {
                                quickActions.innerHTML = data.quick_actions_html;
                            }
                        }
                        if (remindersContainer) {
                            remindersContainer.innerHTML = data?.reminders_html || '';
                            syncReminderAlertState();
                        }
                        if (typeof data?.alert_count !== 'undefined') {
                            if (alertViewAllLink) {
                                if (data?.alert_url) {
                                    alertViewAllLink.href = data.alert_url;
                                }
                            }
                            document.querySelectorAll('[data-home-alert-count]').forEach((node) => {
                                node.textContent = String(data.alert_count);
                                if (node.hasAttribute('data-hide-when-zero')) {
                                    node.classList.toggle('d-none', !Number(data.alert_count));
                                }
                            });
                        }
                        if (data?.top_metrics && typeof data.top_metrics === 'object') {
                            const setMetricText = (selector, value) => {
                                if (value === null || typeof value === 'undefined') {
                                    return;
                                }

                                document.querySelectorAll(selector).forEach((node) => {
                                    node.textContent = String(value);
                                });
                            };
                            const metricText = {
                                '[data-top-children-count]': data.top_metrics.children_count,
                                '[data-top-room-count]': data.top_metrics.rooms_count,
                                '[data-top-staff-count]': data.top_metrics.staff_count,
                                '[data-top-ratio-label]': data.top_metrics.ratio_label,
                                '[data-dashboard-sleeping-count]': data.top_metrics.sleeping_count,
                                '[data-top-activity-count]': data.top_metrics.activity_update_count,
                                '[data-top-medication-count]': data.top_metrics.medication_due_count,
                                '[data-top-incident-count]': data.top_metrics.incident_open_count,
                                '[data-top-pickup-count]': data.top_metrics.pickup_count,
                            };

                            Object.entries(metricText).forEach(([selector, value]) => {
                                setMetricText(selector, value);
                            });

                            // Section 5: the red ratio banner follows the live numbers.
                            const ratioBanner = document.querySelector('[data-ratio-banner]');
                            if (ratioBanner) {
                                const problem = data.top_metrics.ratio_problem || '';
                                ratioBanner.classList.toggle('d-none', problem === '');
                                const bannerText = ratioBanner.querySelector('[data-ratio-banner-text]');
                                if (bannerText) bannerText.textContent = problem;
                            }

                            const registeredChildrenCount = data.top_metrics.registered_children_count ?? data.top_metrics.children_count;
                            const presentChildrenCount = data.top_metrics.present_children_count ?? data.top_metrics.present_count;
                            setMetricText('[data-dashboard-present-count]', presentChildrenCount);
                            if (data.top_metrics.absent_children_count !== null && typeof data.top_metrics.absent_children_count !== 'undefined') {
                                setMetricText('[data-dashboard-absent-count]', data.top_metrics.absent_children_count);
                            }
                            if (registeredChildrenCount !== null && typeof registeredChildrenCount !== 'undefined') {
                                document.querySelectorAll('[data-dashboard-present-label]').forEach((node) => {
                                    node.textContent = `Children present of ${registeredChildrenCount}`;
                                });
                            }

                            document.querySelectorAll('[data-top-ratio-status]').forEach((node) => {
                                node.textContent = data.top_metrics.ratio_status || '';
                                node.hidden = !data.top_metrics.ratio_status;
                                const ratioOk = data.top_metrics.ratio_status_tone === 'good';
                                node.closest('[data-top-ratio-card]')?.classList.toggle('is-ok', ratioOk);
                                const ratioIcon = node.closest('[data-top-ratio-card]')?.querySelector('[data-top-ratio-icon]');
                                ratioIcon?.classList.toggle('fa-circle-check', ratioOk);
                                ratioIcon?.classList.toggle('fa-triangle-exclamation', !ratioOk);
                                node.classList.toggle('is-good', data.top_metrics.ratio_status_tone === 'good');
                                node.classList.toggle('is-warning', data.top_metrics.ratio_status_tone !== 'good');
                            });

                            document.querySelectorAll('[data-top-medication-action]').forEach((node) => {
                                const hasMedicationDue = Number(data.top_metrics.medication_due_count || 0) > 0;
                                node.textContent = hasMedicationDue ? 'View schedule' : 'All clear';
                                node.classList.toggle('is-red', hasMedicationDue);
                                node.classList.toggle('is-blue', !hasMedicationDue);
                            });

                            document.querySelectorAll('[data-top-incident-action]').forEach((node) => {
                                const hasOpenIncident = Number(data.top_metrics.incident_open_count || 0) > 0;
                                node.textContent = hasOpenIncident ? 'Requires follow up' : 'No open incidents';
                                node.classList.toggle('is-red', hasOpenIncident);
                                node.classList.toggle('is-blue', !hasOpenIncident);
                            });
                        }
                        if (scheduleContainer) {
                            scheduleContainer.innerHTML = data?.schedule_html || '';
                        }
                        if (scheduleDateLabel && data?.schedule_date_label) {
                            scheduleDateLabel.textContent = data.schedule_date_label;
                        }
                        if (typeof renderChildPanelTodayRecords === 'function' && activeChildCard) {
                            renderChildPanelTodayRecords(activeChildCard);
                        }
                    } else {
                        const html = await response.text();
                        feedContainer.innerHTML = html;
                        if (typeof renderChildPanelTodayRecords === 'function' && activeChildCard) {
                            renderChildPanelTodayRecords(activeChildCard);
                        }
                    }
                } catch (error) {
                    // No-op on failure.
                }
            };

            if (feedContainer) {
                window.setInterval(() => {
                    if (document.hidden) {
                        return;
                    }

                    if (document.querySelector('.modal.show')) {
                        return;
                    }

                    if (homeDateInput && homeDateInput.value !== getNurseryTodayValue()) {
                        return;
                    }

                    void refreshChildrenForRoom(true);
                    refreshFeed(currentFeedPage);
                }, 10000);
            }

            let activeClearLogsScope = 'all';
            const getClearLogsScopeText = (scope = activeClearLogsScope) => {
                return scope === 'today' ?
                    `today's dashboard logs in this nursery (${getNurseryTodayValue()})` :
                    'all dashboard logs in this nursery';
            };

            const getClearLogsModalTitle = (scope = activeClearLogsScope) => {
                return scope === 'today' ? 'Clear Today Dashboard Logs' : 'Clear All Dashboard Logs';
            };

            const getClearLogsDescription = (scope = activeClearLogsScope) => {
                return scope === 'today' ?
                    `This clears only today's dashboard entries across all rooms, based on the nursery's current date ${getNurseryTodayValue()}. Previous and upcoming days will stay.` :
                    'This clears every dashboard entry across all rooms and dates, not only the records currently shown on screen, including previous and upcoming days.';
            };

            const getClearLogsConfirmLabel = (scope = activeClearLogsScope) => {
                return scope === 'today' ? 'Clear Today Logs' : 'Clear All Logs';
            };

            const syncClearLogsScope = () => {
                if (!clearLogsScopeLabel) {
                    return;
                }

                clearLogsScopeLabel.textContent = getClearLogsScopeText();

                if (clearLogsModalTitle) {
                    clearLogsModalTitle.textContent = getClearLogsModalTitle();
                }

                if (clearLogsDescription) {
                    clearLogsDescription.textContent = getClearLogsDescription();
                }

                if (clearLogsConfirmButton) {
                    clearLogsConfirmButton.textContent = getClearLogsConfirmLabel();
                }
            };

            const setClearLogsStatus = (message, variant = 'success') => {
                if (!clearLogsStatus) {
                    return;
                }

                clearLogsStatus.className = `alert alert-${variant} home-clear-logs-status`;
                clearLogsStatus.textContent = message;
                clearLogsStatus.classList.remove('d-none');
            };

            if (clearLogsTriggers.length && clearLogsModalElement && window.bootstrap) {
                const clearLogsModal = new window.bootstrap.Modal(clearLogsModalElement);

                clearLogsTriggers.forEach((trigger) => {
                    trigger.addEventListener('click', () => {
                        activeClearLogsScope = trigger.dataset.clearLogsTrigger === 'today' ? 'today' : 'all';
                        syncClearLogsScope();
                        clearLogsModal.show();
                    });
                });

                clearLogsConfirmButton?.addEventListener('click', async () => {
                    const originalText = clearLogsConfirmButton.textContent;

                    clearLogsConfirmButton.disabled = true;
                    clearLogsConfirmButton.textContent = 'Clearing...';
                    clearLogsTriggers.forEach((trigger) => {
                        trigger.disabled = true;
                    });

                    try {
                        const response = await fetch('{{ route('home.logs.clear') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                    ?.getAttribute('content') || '',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                scope: activeClearLogsScope,
                            }),
                        });

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(data?.message || 'Unable to clear dashboard logs.');
                        }

                        clearLogsModal.hide();
                        currentFeedPage = 1;
                        await refreshChildrenForRoom(false);
                        await refreshFeed(1);

                        const scopeText = getClearLogsScopeText();
                        setClearLogsStatus(data?.message ? `${data.message} Entire scope: ${scopeText}.` :
                            `Dashboard logs cleared for ${scopeText}.`);
                    } catch (error) {
                        setClearLogsStatus(error?.message || 'Unable to clear dashboard logs.', 'danger');
                    } finally {
                        clearLogsConfirmButton.disabled = false;
                        clearLogsConfirmButton.textContent = originalText;
                        clearLogsTriggers.forEach((trigger) => {
                            trigger.disabled = false;
                        });
                        syncClearLogsScope();
                    }
                });

                clearLogsModalElement.addEventListener('show.bs.modal', syncClearLogsScope);
            }

            const roomForm = document.querySelector('[data-room-form]');
           if (roomForm && roomSelect) {
    roomForm.addEventListener('submit', (event) => {
        event.preventDefault();
    });
    roomSelect.addEventListener('change', async () => {
        syncClearLogsScope();
        // Only refresh if no modal is open
        const anyModalOpen = document.querySelector('.modal.show');
        if (!anyModalOpen) {
            currentFeedPage = 1;
            syncAllRoomInputs();
            await refreshChildrenForRoom();
             await Promise.all([
                 syncBottleLabelsForRoom(),
                 syncActivityLabelsForRoom(),
                 syncSolidLabelsForRoom(),
                 syncCupLabelsForRoom(),
                 syncMoodLabelsForRoom(),
                 syncMilestoneLabelsForRoom(),
                 syncHealthLabelsForRoom(),
                 syncNeedLabelsForRoom(),
                 syncBehaviorLabelsForRoom(),
                 syncBathLabelsForRoom(),
                 refreshFeed(1),
             ]);
        }
    });
}

            const resetMessageForm = () => {
                if (!messageForm || !messageMethodInput) {
                    return;
                }
                messageForm.reset();
                messageForm.action = '{{ route('messages.store') }}';
                messageMethodInput.value = 'POST';
            };

            const resetBottleForm = () => {
                if (!bottleForm || !bottleMethodInput) {
                    return;
                }
                bottleForm.reset();
                bottleForm.action = '{{ route('bottles.store') }}';
                bottleMethodInput.value = 'POST';
                buildBottleNote();
            };

            const syncBottleLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.bottle.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const labels = Array.isArray(data?.labels) ? data.labels : [];
                    const optionsWrap = document.querySelector('.bottle-options');
                    if (!optionsWrap || labels.length === 0) {
                        return;
                    }
                    optionsWrap.innerHTML = '';
                    labels.forEach((label, idx) => {
                        const value = String(label || '')
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        const wrapper = document.createElement('label');
                        wrapper.className = 'form-check';
                        wrapper.innerHTML = `
                        <input class="form-check-input" type="radio" name="bottle_type" value="${value}" ${idx === 0 ? 'checked' : ''}>
                        <span class="form-check-label"></span>
                    `;
                        wrapper.querySelector('.form-check-input')?.setAttribute('data-bottle-label',
                            String(label || ''));
                        wrapper.querySelector('.form-check-label').textContent = label;
                        optionsWrap.appendChild(wrapper);
                    });
                    document.querySelectorAll('input[name="bottle_type"]').forEach((input) => {
                        input.addEventListener('change', buildBottleNote);
                    });
                    buildBottleNote();
                } catch (e) {
                    // ignore
                }
            };

            const syncCupLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.cup.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const labels = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('.cup-options');
                    if (!wrap || labels.length === 0) {
                        return;
                    }
                    wrap.innerHTML = '';
                    labels.forEach((label, idx) => {
                        const value = String(label || '')
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        const el = document.createElement('label');
                        el.className = 'form-check';
                        el.innerHTML = `
                        <input class="form-check-input" type="radio" name="cup_type" value="${value}" ${idx === 0 ? 'checked' : ''}>
                        <span class="form-check-label"></span>
                    `;
                        el.querySelector('.form-check-input')?.setAttribute('data-cup-label',
                            String(label || ''));
                        el.querySelector('.form-check-label').textContent = label;
                        wrap.appendChild(el);
                    });
                    document.querySelectorAll('input[name="cup_type"]').forEach((input) => {
                        input.addEventListener('change', buildCupNote);
                    });
                    buildCupNote();
                } catch (e) {
                    // ignore
                }
            };

            const syncBathLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.bath.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const labels = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('#bathModal .row.g-2');
                    if (!wrap || labels.length === 0) {
                        return;
                    }

                    // Keep the customize link row; rebuild the checkbox rows only.
                    const customizeRow = wrap.querySelector('.col-12.text-end');
                    wrap.innerHTML = '';
                    labels.forEach((label) => {
                        const value = String(label || '')
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');

                        const col = document.createElement('div');
                        col.className = 'col-6';
                        col.innerHTML = `
                        <label class="form-check d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" name="bath_items[]" value="${value}" data-bath-item>
                            <span class="form-check-label"></span>
                        </label>
                    `;
                        col.querySelector('.form-check-label').textContent = label;
                        wrap.appendChild(col);
                    });
                    if (customizeRow) {
                        wrap.appendChild(customizeRow);
                    }
                } catch (e) {
                    // ignore
                }
            };

            const syncNeedLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.need.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const labels = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('#needModal .need-grid');
                    if (!wrap || labels.length === 0) {
                        return;
                    }

                    wrap.innerHTML = '';
                    labels.forEach((label) => {
                        const value = String(label || '')
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');

                        const el = document.createElement('label');
                        el.className = 'form-check';
                        el.innerHTML = `
                        <input class="form-check-input" type="checkbox" name="need_items[]" value="${value}">
                        <span class="form-check-label"></span>
                    `;
                        el.querySelector('.form-check-label').textContent = label;
                        wrap.appendChild(el);
                    });

                    // Re-bind after rebuild so note updates work.
                    document.querySelectorAll('#needModal input[name=\"need_items[]\"]').forEach((
                        input) => {
                        input.addEventListener('change', syncNeedNoteFromItems);
                    });
                    syncNeedNoteFromItems();
                } catch (e) {
                    // ignore
                }
            };

            const syncActivityLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.activity.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const labels = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('.activity-options');
                    if (!wrap || labels.length === 0) {
                        return;
                    }
                    wrap.innerHTML = '';
                    labels.forEach((label, idx) => {
                        const value = String(label || '')
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        const el = document.createElement('label');
                        el.className = 'form-check';
                        el.innerHTML = `
                        <input class="form-check-input" type="radio" name="activity_type" value="${value}" ${idx === 0 ? 'checked' : ''}>
                        <span class="form-check-label"></span>
                    `;
                        el.querySelector('.form-check-label').textContent = label;
                        wrap.appendChild(el);
                    });
                    // Re-bind note rebuild for new radio set.
                    document.querySelectorAll('input[name="activity_type"]').forEach((input) => {
                        input.addEventListener('change', buildActivityNote);
                    });
                    buildActivityNote();
                } catch (e) {
                    // ignore
                }
            };

            const syncSolidLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.solid.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const rows = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('.solid-options');
                    if (!wrap || rows.length === 0) {
                        return;
                    }
                    wrap.innerHTML = '';
                    rows.forEach((row, idx) => {
                        const title = (row && typeof row === 'object') ? (row.title || '') : '';
                        const message = (row && typeof row === 'object') ? (row.message || '') : '';
                        if (!title) {
                            return;
                        }
                        const value = String(title)
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        const el = document.createElement('label');
                        el.className = 'form-check';
                        el.innerHTML = `
                        <input class="form-check-input" type="radio" name="solid_type" value="${value}" ${idx === 0 ? 'checked' : ''}>
                        <span class="form-check-label"></span>
                    `;
                        el.querySelector('.form-check-input')?.setAttribute('data-solid-message',
                            message);
                        el.querySelector('.form-check-label').textContent = title;
                        wrap.appendChild(el);
                    });
                    document.querySelectorAll('input[name="solid_type"]').forEach((input) => {
                        input.addEventListener('change', buildSolidNote);
                    });
                    buildSolidNote();
                } catch (e) {
                    // ignore
                }
            };

            const syncMoodLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.mood.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const rows = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('#moodModal .mood-grid');
                    if (!wrap || rows.length === 0) {
                        return;
                    }
                    wrap.innerHTML = '';
                    rows.forEach((row, idx) => {
                        const title = (row && typeof row === 'object') ? (row.title || '') : '';
                        const message = (row && typeof row === 'object') ? (row.message || '') : '';
                        if (!title) {
                            return;
                        }
                        const value = String(title)
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        const el = document.createElement('label');
                        el.className = 'form-check';
                        el.innerHTML = `
                        <input class="form-check-input" type="radio" name="mood_type" value="${value}" ${idx === 0 ? 'checked' : ''}>
                        <span class="form-check-label"></span>
                    `;
                        el.querySelector('.form-check-input')?.setAttribute('data-mood-message',
                            message);
                        el.querySelector('.form-check-label').textContent = title;
                        wrap.appendChild(el);
                    });
                    document.querySelectorAll('input[name="mood_type"]').forEach((input) => {
                        input.addEventListener('change', buildMoodNote);
                    });
                    buildMoodNote();
                } catch (e) {
                    // ignore
                }
            };

            const syncMilestoneLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.milestone.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const rows = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('#milestoneModal .mood-grid');
                    if (!wrap || rows.length === 0) {
                        return;
                    }
                    wrap.innerHTML = '';
                    rows.forEach((row, idx) => {
                        const title = (row && typeof row === 'object') ? (row.title || '') : '';
                        const message = (row && typeof row === 'object') ? (row.message || '') : '';
                        if (!title) {
                            return;
                        }
                        const value = String(title)
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        const el = document.createElement('label');
                        el.className = 'form-check';
                        el.innerHTML = `
                        <input class="form-check-input" type="radio" name="milestone_type" value="${value}" ${idx === 0 ? 'checked' : ''}>
                        <span class="form-check-label"></span>
                    `;
                        el.querySelector('.form-check-input')?.setAttribute(
                            'data-milestone-message', message);
                        el.querySelector('.form-check-label').textContent = title;
                        wrap.appendChild(el);
                    });
                    document.querySelectorAll('#milestoneModal input[name="milestone_type"]').forEach((
                        input) => {
                        input.addEventListener('change', buildMilestoneNote);
                    });
                    buildMilestoneNote();
                } catch (e) {
                    // ignore
                }
            };

            const applyTemplate = (template, vars) => {
                let out = String(template || '');
                Object.entries(vars || {}).forEach(([key, value]) => {
                    out = out.replaceAll(`<${key}>`, String(value ?? ''));
                });
                return out;
            };

            const syncHealthLabelsForRoom = async () => {
                try {
                    const roomId = roomSelect ? roomSelect.value : '';
                    const url = new URL('{{ route('labels.health.data') }}', window.location.origin);
                    if (roomId) {
                        url.searchParams.set('room_id', roomId);
                    }
                    const res = await fetch(url.toString(), {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) {
                        return;
                    }
                    const data = await res.json();
                    const rows = Array.isArray(data?.labels) ? data.labels : [];
                    const wrap = document.querySelector('#healthModal .health-options');
                    if (!wrap || rows.length === 0) {
                        return;
                    }

                    wrap.innerHTML = '';
                    rows.forEach((row, idx) => {
                        const title = (row && typeof row === 'object') ? (row.title || '') : '';
                        const message = (row && typeof row === 'object') ? (row.message || '') : '';
                        if (!title) {
                            return;
                        }
                        const value = String(title)
                            .toLowerCase()
                            .replace(/[^a-z0-9]+/g, '_')
                            .replace(/^_+|_+$/g, '');
                        const el = document.createElement('label');
                        el.className = 'form-check';
                        el.innerHTML = `
                        <input class="form-check-input" type="checkbox" name="health_type[]" value="${value}">
                        <span class="form-check-label"></span>
                    `;
                        el.querySelector('.form-check-input')?.setAttribute('data-health-message',
                            message);
                        el.querySelector('.form-check-label').textContent = title;
                        wrap.appendChild(el);
                    });

                    document.querySelectorAll('#healthModal input[name="health_type[]"], #healthModal input[name="health_type"]').forEach((input) => {
                        input.addEventListener('change', buildHealthNote);
                    });
                    buildHealthNote();
                } catch (e) {
                    // ignore
                }
            };

            const homeDateButton = document.querySelector('[data-home-date]');
            const homeDateInput = document.querySelector('[data-home-date-input]');
            const homeDatePrev = document.querySelector('.home-date-nav[aria-label="Previous day"]');
            const homeDateNext = document.querySelector('.home-date-nav[aria-label="Next day"]');
            if (homeDateButton && homeDateInput) {
                const formatHomeDate = (value) => {
                    if (!value) {
                        return 'Today';
                    }
                    const date = new Date(`${value}T00:00:00`);
                    const today = new Date();
                    const compactDate = date.toLocaleDateString('en-GB', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric',
                    }).replace(/,/g, '');

                    if (date.toDateString() === today.toDateString()) {
                        return `Today, ${compactDate}`;
                    }

                    return compactDate;
                };

                const setHomeDate = (date) => {
                    const yyyy = date.getFullYear();
                    const mm = `${date.getMonth() + 1}`.padStart(2, '0');
                    const dd = `${date.getDate()}`.padStart(2, '0');
                    const value = `${yyyy}-${mm}-${dd}`;
                    homeDateInput.value = value;
                    homeDateButton.textContent = formatHomeDate(value);
                    syncSleepContextDate();
                    currentFeedPage = 1;
                    refreshFeed(1);
                    refreshChildrenForRoom();
                };

                homeDateButton.addEventListener('click', () => {
                    const rect = homeDateButton.getBoundingClientRect();
                    homeDateInput.style.left = `${rect.left}px`;
                    homeDateInput.style.top = `${rect.bottom + 4}px`;
                    homeDateInput.showPicker ? homeDateInput.showPicker() : homeDateInput.focus();
                });
                homeDateInput.addEventListener('change', () => {
                    homeDateButton.textContent = formatHomeDate(homeDateInput.value);
                    syncSleepContextDate();
                    currentFeedPage = 1;
                    refreshFeed(1);
                    refreshChildrenForRoom();
                });

                if (homeDatePrev && homeDateNext) {
                    homeDatePrev.addEventListener('click', () => {
                        const currentValue = homeDateInput.value;
                        const baseDate = currentValue ? new Date(`${currentValue}T00:00:00`) : new Date();
                        baseDate.setDate(baseDate.getDate() - 1);
                        setHomeDate(baseDate);
                    });

                    homeDateNext.addEventListener('click', () => {
                        const currentValue = homeDateInput.value;
                        const baseDate = currentValue ? new Date(`${currentValue}T00:00:00`) : new Date();
                        baseDate.setDate(baseDate.getDate() + 1);
                        setHomeDate(baseDate);
                    });
                }
            }

            const dateButton = document.querySelector('[data-message-date]');
            const timeButton = document.querySelector('[data-message-time]');
            const dateInput = document.querySelector('[data-message-date-input]');
            const timeInput = document.querySelector('[data-message-time-input]');

            const formatTimeLegacy = (value) => {
                if (!value) {
                    return '6:00 PM';
                }
                const [hour, minute] = value.split(':').map(Number);
                const isPm = hour >= 12;
                const displayHour = hour % 12 || 12;
                return `${displayHour}:${minute.toString().padStart(2, '0')} ${isPm ? 'PM' : 'AM'}`;
            };

            const positionPicker = (trigger, input) => {
                const rect = trigger.getBoundingClientRect();
                input.style.left = `${rect.left}px`;
                input.style.top = `${rect.bottom + 4}px`;
            };

            if (dateButton && dateInput) {
                dateButton.addEventListener('click', () => {
                    positionPicker(dateButton, dateInput);
                    dateInput.showPicker ? dateInput.showPicker() : dateInput.focus();
                });
                dateInput.addEventListener('change', () => {
                    const value = dateInput.value;
                    if (!value) {
                        return;
                    }
                    const date = new Date(`${value}T00:00:00`);
                    const today = new Date();
                    const isToday = date.toDateString() === today.toDateString();
                    dateButton.textContent = isToday ? 'Today' : date.toLocaleDateString('en-GB');
                });
            }

            if (timeButton && timeInput) {
                timeButton.addEventListener('click', () => {
                    positionPicker(timeButton, timeInput);
                    timeInput.showPicker ? timeInput.showPicker() : timeInput.focus();
                });
                timeInput.addEventListener('change', () => {
                    timeButton.textContent = formatTime(timeInput.value);
                });
            }

            const bottleDateButton = document.querySelector('[data-bottle-date]');
            const bottleTimeButton = document.querySelector('[data-bottle-time]');
            const bottleDateInput = document.querySelector('[data-bottle-date-input]');
            const bottleTimeInput = document.querySelector('[data-bottle-time-input]');

            if (bottleDateButton && bottleDateInput) {
                bottleDateButton.addEventListener('click', () => {
                    positionPicker(bottleDateButton, bottleDateInput);
                    bottleDateInput.showPicker ? bottleDateInput.showPicker() : bottleDateInput.focus();
                });
                bottleDateInput.addEventListener('change', () => {
                    const value = bottleDateInput.value;
                    if (!value) {
                        return;
                    }
                    const date = new Date(`${value}T00:00:00`);
                    const today = new Date();
                    const isToday = date.toDateString() === today.toDateString();
                    bottleDateButton.textContent = isToday ? 'Today' : date.toLocaleDateString('en-GB');
                });
            }

            if (bottleTimeButton && bottleTimeInput) {
                bottleTimeButton.addEventListener('click', () => {
                    positionPicker(bottleTimeButton, bottleTimeInput);
                    bottleTimeInput.showPicker ? bottleTimeInput.showPicker() : bottleTimeInput.focus();
                });
                bottleTimeInput.addEventListener('change', () => {
                    bottleTimeButton.textContent = formatTime(bottleTimeInput.value);
                });
            }

            const imageInput = document.querySelector('[data-message-images]');
            const preview = document.querySelector('[data-message-preview]');
            const messageRemoveInputs = document.querySelector('[data-message-remove-inputs]');
            const ensureMessageInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `message-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };

            const appendMessagePreview = (input) => {
                if (!preview) {
                    return;
                }
                const inputId = ensureMessageInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = document.querySelector(
                            `.message-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    preview.appendChild(wrapper);
                });
            };

            const preserveMessageInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.message-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'message-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureMessageInputId(input);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.messageImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendMessagePreview(freshInput);
                    preserveMessageInput(freshInput);
                });
            };

            if (imageInput && preview) {
                imageInput.addEventListener('change', () => {
                    appendMessagePreview(imageInput);
                    preserveMessageInput(imageInput);
                });
            }

            const bottleInput = document.querySelector('[data-bottle-images]');
            const bottlePreview = document.querySelector('[data-bottle-preview]');
            const bottleRemoveInputs = document.querySelector('[data-bottle-remove-inputs]');
            const ensureBottleInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `bottle-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };

            const appendBottlePreview = (input) => {
                if (!bottlePreview) {
                    return;
                }
                const inputId = ensureBottleInputId(input);
                Array.from(input.files || []).forEach((file) => {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'message-preview-item';
                    wrapper.dataset.inputId = inputId;
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.onload = () => URL.revokeObjectURL(img.src);
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'message-preview-remove';
                    remove.innerHTML = '&times;';
                    remove.addEventListener('click', () => {
                        wrapper.remove();
                        const hiddenInput = document.querySelector(
                            `.bottle-hidden-inputs input[data-input-id="${inputId}"]`);
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    });
                    wrapper.appendChild(img);
                    wrapper.appendChild(remove);
                    bottlePreview.appendChild(wrapper);
                });
            };

            const preserveBottleInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const label = input.closest('.message-upload');
                if (!label) {
                    return;
                }
                const container = label.parentElement;
                let hiddenWrap = container.querySelector('.bottle-hidden-inputs');
                if (!hiddenWrap) {
                    hiddenWrap = document.createElement('div');
                    hiddenWrap.className = 'bottle-hidden-inputs d-none';
                    container.appendChild(hiddenWrap);
                }
                input.dataset.inputId = ensureBottleInputId(input);
                hiddenWrap.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                freshInput.dataset.bottleImages = '';
                label.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    appendBottlePreview(freshInput);
                    preserveBottleInput(freshInput);
                });
            };

            if (bottleInput && bottlePreview) {
                bottleInput.addEventListener('change', () => {
                    appendBottlePreview(bottleInput);
                    preserveBottleInput(bottleInput);
                });
            }

            const noteEditButton = document.querySelector('[data-bottle-note-edit]');
            const noteInput = document.querySelector('[data-bottle-note-input]');
            if (noteEditButton && noteInput) {
                noteEditButton.addEventListener('click', () => {
                    noteInput.disabled = !noteInput.disabled;
                    if (!noteInput.disabled) {
                        noteInput.focus();
                    }
                });
            }

            const addNoteButton = document.querySelector('[data-bottle-add-note]');
            const noteTextarea = document.querySelector('[data-bottle-note-textarea]');
            if (addNoteButton && noteTextarea) {
                addNoteButton.addEventListener('click', () => {
                    addNoteButton.classList.add('d-none');
                    noteTextarea.classList.remove('d-none');
                    const textarea = noteTextarea.querySelector('textarea');
                    if (textarea) {
                        textarea.focus();
                    }
                });
            }

            const quantityInput = document.querySelector('[data-bottle-quantity]');
            const unitSelect = document.querySelector('[data-bottle-unit]');
            const noteBaseInput = document.querySelector('[data-bottle-note-input]');
            const typeRadios = document.querySelectorAll('input[name="bottle_type"]');
            const buildBottleNote = () => {
                if (!noteBaseInput) return;

                const selectedChildren = document.querySelectorAll('input[name="bottle_children[]"]:checked');
                const qty = quantityInput?.value || '0';
                const unit = unitSelect?.value || 'oz';
                const selectedBottle = document.querySelector('input[name="bottle_type"]:checked');
                const type = (selectedBottle?.getAttribute('data-bottle-label') ||
                    selectedBottle?.closest('label')?.querySelector('.form-check-label')?.textContent ||
                    selectedBottle?.value || 'milk').trim();
                const hours = parseInt(document.querySelector('[data-bottle-hours]')?.value || '0', 10);
                const minutes = parseInt(document.querySelector('[data-bottle-minutes]')?.value || '0', 10);
                const totalMinutes = (hours * 60) + minutes;
                const durationLabel = totalMinutes > 0 ?
                    ` (${hours ? `${hours}h ` : ''}${minutes ? `${minutes}m` : ''})` : '';
                const reactionValue = document.querySelector('input[name="bottle_reaction"]:checked')?.value ||
                    '';
                const reactionMap = {
                    happy: '😊',
                    smile: '🙂',
                    okay: '😐',
                    sad: '☹️'
                };
                const reactionEmoji = reactionMap[reactionValue] ? ` ${reactionMap[reactionValue]}` : '';

                if (selectedChildren.length === 0) {
                    noteBaseInput.value =
                        `No child selected - ${qty} ${unit} of ${type}${durationLabel}${reactionEmoji}`;
                } else if (selectedChildren.length === 1) {
                    const name = selectedChildren[0].closest('.message-child')?.querySelector(
                        '.message-child-name')?.textContent?.trim() || 'Child';
                    noteBaseInput.value =
                        `${name} drank ${qty} ${unit} of ${type}${durationLabel}${reactionEmoji}`;
                } else {
                    const names = Array.from(selectedChildren).map(child =>
                        child.closest('.message-child')?.querySelector('.message-child-name')?.textContent
                        ?.trim() || 'Child'
                    ).join(', ');
                    noteBaseInput.value =
                        `${names} drank ${qty} ${unit} of ${type}${durationLabel}${reactionEmoji}`;
                }
            };

            if (quantityInput) {
                quantityInput.addEventListener('input', buildBottleNote);
            }
            if (unitSelect) {
                unitSelect.addEventListener('change', buildBottleNote);
            }
            typeRadios.forEach((radio) => {
                radio.addEventListener('change', buildBottleNote);
            });

            document.querySelectorAll('input[name="bottle_children[]"]').forEach((input) => {
                input.addEventListener('change', buildBottleNote);
            });

            document.querySelectorAll('input[name="bottle_reaction"]').forEach((input) => {
                input.addEventListener('change', buildBottleNote);
            });

            document.querySelectorAll('[data-bottle-hours], [data-bottle-minutes]').forEach((input) => {
                input.addEventListener('change', buildBottleNote);
            });

            if (bottleForm) {
                bottleForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    // Keep base note input disabled in UI, but still submit its value.
                    buildBottleNote();
                    const formData = new FormData(bottleForm);
                    const baseFromDisabled = document.querySelector('[data-bottle-note-input]')
                        ?.value || '';
                    if (baseFromDisabled) {
                        formData.set('bottle_note', baseFromDisabled);
                    }
                    const extraNote = document.querySelector('[data-bottle-note-extra]')?.value
                        ?.trim() || '';
                    formData.set('bottle_note_extra', extraNote);

                    try {
                        const response = await fetch(bottleForm.action, {
                            method: bottleMethodInput?.value === 'PUT' ? 'POST' : 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (bottleModal) {
                            bottleModal.hide();
                        }
                        resetBottleForm();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            const saveButton = document.querySelector('[data-message-save]');
            const errorBox = document.querySelector('[data-message-error]');
            if (saveButton && messageForm) {
                messageForm.addEventListener('submit', async (event) => {
                    const selectedChildren = document.querySelectorAll('.message-child input:checked');
                    const messageText = document.querySelector('.message-text')?.value.trim() || '';
                    const isValid = selectedChildren.length > 0 && messageText !== '';
                    if (!isValid) {
                        event.preventDefault();
                        if (errorBox) {
                            errorBox.classList.remove('d-none');
                        }
                        return;
                    }
                    if (errorBox) {
                        errorBox.classList.add('d-none');
                    }
                    event.preventDefault();
                    const formData = new FormData(messageForm);
                    try {
                        const response = await fetch(messageForm.action, {
                            method: messageMethodInput?.value === 'PUT' ? 'POST' : 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]')?.getAttribute('content') ||
                                    '',
                                'Accept': 'application/json',
                            },
                            body: formData,
                        });
                        if (!response.ok) {
                            return;
                        }
                        if (modal) {
                            modal.hide();
                        }
                        resetMessageForm();
                        refreshFeed();
                    } catch (error) {
                        // No-op on failure.
                    }
                });
            }

            if (feedContainer) {
                feedContainer.addEventListener('click', async (event) => {
                    const editButton = event.target.closest('[data-feed-edit]');
                    if (!editButton) {
                        return;
                    }
                    event.preventDefault();
                    const card = editButton.closest('[data-feed-type]');
                    if (!card) {
                        return;
                    }
                    const type = card.getAttribute('data-feed-type');
                    if (type === 'message' && modal) {
                        const id = card.getAttribute('data-feed-id');
                        const body = card.getAttribute('data-feed-body') || '';
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const staffOnly = card.getAttribute('data-feed-staff-only') === '1';
                        messageForm.action = '{{ route('messages.update', 'MESSAGE_ID') }}'.replace(
                            'MESSAGE_ID', id);
                        messageMethodInput.value = 'PUT';
                        const messageTextArea = messageForm.querySelector('textarea[name="message_body"]');
                        if (messageTextArea) {
                            messageTextArea.value = body;
                        }
                        messageForm.querySelectorAll('input[name="message_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        const staffOnlyInput = messageForm.querySelector(
                            'input[type="checkbox"][name="staff_only"]');
                        if (staffOnlyInput) {
                            staffOnlyInput.checked = staffOnly;
                        }
                        const dateInput = messageForm.querySelector('[data-message-date-input]');
                        const timeInput = messageForm.querySelector('[data-message-time-input]');
                        const dateButton = messageForm.querySelector('[data-message-date]');
                        const timeButton = messageForm.querySelector('[data-message-time]');
                        if (dateInput && date) {
                            dateInput.value = date;
                            dateButton.textContent = date;
                        }
                        if (timeInput && time) {
                            timeInput.value = time;
                            timeButton.textContent = formatTime(time);
                        }
                        if (preview) {
                            preview.innerHTML = '';
                            if (messageRemoveInputs) {
                                messageRemoveInputs.innerHTML = '';
                            }
                            const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                                Boolean);
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Message attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (messageRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_message_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        messageRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                preview.appendChild(wrapper);
                            });
                        }
                        modal.show();
                    }
                    if (type === 'bottle' && bottleModal) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const qty = card.getAttribute('data-feed-qty') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'oz';
                        const typeValue = card.getAttribute('data-feed-type-value') || 'milk';
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        bottleForm.action = '{{ route('bottles.update', 'BOTTLE_ID') }}'.replace(
                            'BOTTLE_ID', id);
                        bottleMethodInput.value = 'PUT';
                        await syncBottleLabelsForRoom();
                        bottleForm.querySelectorAll('input[name="bottle_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        const dateInput = bottleForm.querySelector('[data-bottle-date-input]');
                        const timeInput = bottleForm.querySelector('[data-bottle-time-input]');
                        const dateButton = bottleForm.querySelector('[data-bottle-date]');
                        const timeButton = bottleForm.querySelector('[data-bottle-time]');
                        if (dateInput && date) {
                            dateInput.value = date;
                            dateButton.textContent = date;
                        }
                        if (timeInput && time) {
                            timeInput.value = time;
                            timeButton.textContent = formatTime(time);
                        }
                        const hoursInput = bottleForm.querySelector('[data-bottle-hours]');
                        const minutesInput = bottleForm.querySelector('[data-bottle-minutes]');
                        if (hoursInput && minutesInput) {
                            hoursInput.value = Math.floor(durationMinutes / 60);
                            minutesInput.value = durationMinutes % 60;
                        }
                        const qtyInput = bottleForm.querySelector('[data-bottle-quantity]');
                        const unitSelect = bottleForm.querySelector('[data-bottle-unit]');
                        if (qtyInput) {
                            qtyInput.value = qty;
                        }
                        if (unitSelect) {
                            unitSelect.value = unit;
                        }
                        bottleForm.querySelectorAll('input[name="bottle_type"]').forEach((input) => {
                            input.checked = input.value === typeValue;
                        });
                        bottleForm.querySelectorAll('input[name="bottle_reaction"]').forEach((input) => {
                            input.checked = input.value === reaction;
                        });
                        const noteInput = bottleForm.querySelector('[data-bottle-note-input]');
                        const addNoteButton = bottleForm.querySelector('[data-bottle-add-note]');
                        const noteTextareaWrap = bottleForm.querySelector('[data-bottle-note-textarea]');
                        const extraNoteInput = bottleForm.querySelector('[data-bottle-note-extra]');
                        if (noteInput) {
                            noteInput.value = note;
                        }
                        if (extraNoteInput) {
                            extraNoteInput.value = extraNote;
                        }
                        if (noteTextareaWrap && addNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            noteTextareaWrap.classList.toggle('d-none', !hasExtra);
                            addNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (bottlePreview) {
                            bottlePreview.innerHTML = '';
                            if (bottleRemoveInputs) {
                                bottleRemoveInputs.innerHTML = '';
                            }
                            const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                                Boolean);
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Bottle attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (bottleRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_bottle_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        bottleRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                bottlePreview.appendChild(wrapper);
                            });
                        }
                        // Keep note base aligned to current inputs if it wasn't saved yet.
                        if (!note) {
                            buildBottleNote();
                        }
                        bottleModal.show();
                    }
                    if (type === 'diaper' && diaperModal && diaperForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const diaperType = card.getAttribute('data-feed-diaper-type') || 'bm';
                        const openAir = card.getAttribute('data-feed-open-air') === '1';
                        const cream = card.getAttribute('data-feed-diaper-cream') === '1';
                        const leak = card.getAttribute('data-feed-diaper-leak') === '1';
                        const quantity = card.getAttribute('data-feed-quantity') || '';
                        const stoolConsistency = card.getAttribute('data-feed-stool-consistency') || '';
                        const stoolColor = card.getAttribute('data-feed-stool-color') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        diaperForm.action = '{{ route('diapers.update', 'DIAPER_ID') }}'.replace(
                            'DIAPER_ID', id);
                        const methodInput = diaperForm.querySelector('[data-diaper-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        diaperForm.querySelectorAll('input[name="diaper_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (diaperDateInput && date) {
                            diaperDateInput.value = date;
                            diaperDateButton.textContent = date;
                        }
                        if (diaperTimeInput && time) {
                            diaperTimeInput.value = time;
                            diaperTimeButton.textContent = formatTime(time);
                        }
                        diaperForm.querySelectorAll('input[name="diaper_type"]').forEach((input) => {
                            input.checked = input.value === diaperType;
                        });
                        diaperForm.querySelector('input[name="open_air_accident"]').checked = openAir;
                        diaperForm.querySelector('input[name="diaper_cream"]').checked = cream;
                        diaperForm.querySelector('input[name="diaper_leak"]').checked = leak;
                        const quantitySelect = diaperForm.querySelector('select[name="diaper_quantity"]');
                        const consistencySelect = diaperForm.querySelector(
                            'select[name="stool_consistency"]');
                        const colorSelect = diaperForm.querySelector('select[name="stool_color"]');
                        if (quantitySelect) {
                            quantitySelect.value = quantity;
                        }
                        if (consistencySelect) {
                            consistencySelect.value = stoolConsistency;
                        }
                        if (colorSelect) {
                            colorSelect.value = stoolColor;
                        }
                        if (diaperNoteInput && note) {
                            diaperNoteInput.value = note;
                        }
                        const noteTextarea = document.querySelector('[data-diaper-note-textarea]');
                        const addNoteButton = document.querySelector('[data-diaper-add-note]');
                        const extraNoteField = document.querySelector('[data-diaper-note-extra]');
                        if (noteTextarea && addNoteButton) {
                            var extraNote = document.querySelector('[data-diaper-note-extra]').value;
                            const hasExtra = extraNote.trim().length > 0;
                            noteTextarea.classList.toggle('d-none', !hasExtra);
                            addNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (extraNoteField) {
                            extraNoteField.value = extraNote;
                        }
                        if (diaperPreview) {
                            diaperPreview.innerHTML = '';
                            if (diaperRemoveInputs) {
                                diaperRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Nappy attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (diaperRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_diaper_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        diaperRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                diaperPreview.appendChild(wrapper);
                            });
                        }
                        updateDiaperFields();
                        diaperModal.show();
                    }
                    if (type === 'sleep' && sleepModal && sleepForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const start = card.getAttribute('data-feed-start');
                        const end = card.getAttribute('data-feed-end');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const note = card.getAttribute('data-feed-note') || '';
                        clearSleepManualSelectionFlags();
                        sleepForm.dataset.sleepContext = 'edit';
                        sleepForm.action = '{{ route('sleeps.update', 'SLEEP_ID') }}'.replace('SLEEP_ID',
                            id);
                        if (sleepMethodInput) {
                            sleepMethodInput.value = 'PUT';
                        }
                        if (sleepActionInput) {
                            sleepActionInput.value = 'edit';
                        }
                        if (sleepSubmitButton) {
                            sleepSubmitButton.disabled = false;
                            sleepSubmitButton.textContent = 'Update Sleep';
                        }
                        if (sleepStatus) {
                            sleepStatus.textContent = 'Editing sleep entry.';
                        }
                        sleepForm.querySelectorAll('input[name="sleep_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (sleepDateInput && date) {
                            sleepDateInput.value = date;
                            sleepDateButton.textContent = date;
                        }
                        if (sleepStartInput && start) {
                            sleepStartInput.value = start;
                            sleepStartButton.textContent = formatTime(start);
                        }
                        if (sleepEndInput && end) {
                            sleepEndInput.value = end;
                            sleepEndButton.textContent = formatTime(end);
                        }
                        const hoursInput = sleepForm.querySelector('[data-sleep-hours]');
                        const minutesInput = sleepForm.querySelector('[data-sleep-minutes]');
                        if (hoursInput && minutesInput) {
                            hoursInput.value = Math.floor(durationMinutes / 60);
                            minutesInput.value = durationMinutes % 60;
                        }
                        const noteField = sleepForm.querySelector('[data-sleep-note]');
                        if (noteField) {
                            noteField.value = note;
                        }
                        resetSleepNoteUi();
                        if (sleepNoteTextarea && sleepAddNoteButton) {
                            const hasNote = note.trim().length > 0;
                            sleepNoteTextarea.classList.toggle('d-none', !hasNote);
                            sleepAddNoteButton.classList.toggle('d-none', hasNote);
                        }
                        sleepModal.show();
                    }
                    if (type === 'activity' && activityModal && activityForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const start = card.getAttribute('data-feed-start');
                        const end = card.getAttribute('data-feed-end');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const activityType = card.getAttribute('data-feed-activity-type') ||
                            'playing_alone';
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const portfolio = card.getAttribute('data-feed-portfolio') === '1';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        activityForm.action = '{{ route('activities.update', 'ACTIVITY_ID') }}'.replace(
                            'ACTIVITY_ID', id);
                        const methodInput = activityForm.querySelector('[data-activity-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        await syncActivityLabelsForRoom();
                        activityForm.querySelectorAll('input[name="activity_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (activityDateInput && date) {
                            activityDateInput.value = date;
                            activityDateButton.textContent = date;
                        }
                        if (activityStartInput && start) {
                            activityStartInput.value = start;
                            activityStartButton.textContent = formatTime(start);
                        }
                        if (activityEndInput && end) {
                            activityEndInput.value = end;
                            activityEndButton.textContent = formatTime(end);
                        }
                        const hoursInput = activityForm.querySelector('[data-activity-hours]');
                        const minutesInput = activityForm.querySelector('[data-activity-minutes]');
                        if (hoursInput && minutesInput) {
                            hoursInput.value = Math.floor(durationMinutes / 60);
                            minutesInput.value = durationMinutes % 60;
                        }
                        activityForm.querySelectorAll('input[name="activity_type"]').forEach((input) => {
                            input.checked = input.value === activityType;
                        });
                        activityForm.querySelectorAll('input[name="activity_reaction"]').forEach((
                            input) => {
                            input.checked = input.value === reaction;
                        });
                        if (activityNoteInput && note) {
                            activityNoteInput.value = note;
                        }
                        if (activityNoteTextarea && activityAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            activityNoteTextarea.classList.toggle('d-none', !hasExtra);
                            activityAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        const extraNoteField = activityForm.querySelector('[data-activity-note-extra]');
                        if (extraNoteField) {
                            extraNoteField.value = extraNote;
                        }
                        const portfolioInput = activityForm.querySelector(
                            'input[name="activity_portfolio"]');
                        if (portfolioInput) {
                            portfolioInput.checked = portfolio;
                        }
                        if (activityPreview) {
                            activityPreview.innerHTML = '';
                            if (activityRemoveInputs) {
                                activityRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Activity attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (activityRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_activity_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        activityRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                activityPreview.appendChild(wrapper);
                            });
                        }
                        if (!note) {
                            buildActivityNote();
                        }
                        activityModal.show();
                    }
                    if (type === 'photo' && photoModal && photoForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const title = card.getAttribute('data-feed-title') || '';
                        const portfolio = card.getAttribute('data-feed-portfolio') === '1';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        photoForm.action = '{{ route('photos.update', 'PHOTO_ID') }}'.replace('PHOTO_ID',
                            id);
                        const methodInput = photoForm.querySelector('[data-photo-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        photoForm.querySelectorAll('input[name="photo_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (photoDateInput && date) {
                            photoDateInput.value = date;
                            photoDateButton.textContent = date;
                        }
                        if (photoTimeInput && time) {
                            photoTimeInput.value = time;
                            photoTimeButton.textContent = formatTime(time);
                        }
                        const titleInput = photoForm.querySelector('[data-photo-title]');
                        if (titleInput) {
                            titleInput.value = title;
                        }
                        const portfolioInput = photoForm.querySelector('[data-photo-portfolio]');
                        if (portfolioInput) {
                            portfolioInput.checked = portfolio;
                        }
                        if (photoPreview) {
                            photoPreview.innerHTML = '';
                            if (photoRemoveInputs) {
                                photoRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Photo attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (photoRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_photo_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        photoRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                photoPreview.appendChild(wrapper);
                            });
                        }
                        photoModal.show();
                    }
                    if (type === 'diary' && diaryModal && diaryForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const title = card.getAttribute('data-feed-title') || '';
                        const notes = card.getAttribute('data-feed-notes') || '';
                        const portfolio = card.getAttribute('data-feed-portfolio') === '1';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        diaryForm.action = '{{ route('diaries.update', 'DIARY_ID') }}'.replace('DIARY_ID',
                            id);
                        const methodInput = diaryForm.querySelector('[data-diary-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        diaryForm.querySelectorAll('input[name="diary_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (diaryDateInput && date) {
                            diaryDateInput.value = date;
                            diaryDateButton.textContent = date;
                        }
                        if (diaryTimeInput && time) {
                            diaryTimeInput.value = time;
                            diaryTimeButton.textContent = formatTime(time);
                        }
                        const titleInput = diaryForm.querySelector('[data-diary-title]');
                        if (titleInput) {
                            titleInput.value = title;
                        }
                        const notesInput = diaryForm.querySelector('[data-diary-notes]');
                        if (notesInput) {
                            notesInput.value = notes;
                        }
                        const portfolioInput = diaryForm.querySelector('[data-diary-portfolio]');
                        if (portfolioInput) {
                            portfolioInput.checked = portfolio;
                        }
                        if (diaryPreview) {
                            diaryPreview.innerHTML = '';
                            if (diaryRemoveInputs) {
                                diaryRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Diary attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (diaryRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_diary_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        diaryRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                diaryPreview.appendChild(wrapper);
                            });
                        }
                        diaryModal.show();
                    }
                    if (type === 'solid' && solidModal && solidForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const start = card.getAttribute('data-feed-start');
                        const end = card.getAttribute('data-feed-end');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const solidType = card.getAttribute('data-feed-solid-type') || 'ate_food';
                        const qtyAmount = card.getAttribute('data-feed-qty-amount') || '';
                        const qtyUnit = card.getAttribute('data-feed-qty-unit') || '';
                        const menuType = card.getAttribute('data-feed-menu-type') || '';
                        const foodItem = card.getAttribute('data-feed-food-item') || '';
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        solidForm.action = '{{ route('solids.update', 'SOLID_ID') }}'.replace('SOLID_ID',
                            id);
                        const methodInput = solidForm.querySelector('[data-solid-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        await syncSolidLabelsForRoom();
                        solidForm.querySelectorAll('input[name="solid_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (solidDateInput && date) {
                            solidDateInput.value = date;
                            solidDateButton.textContent = date;
                        }
                        if (solidStartInput && start) {
                            solidStartInput.value = start;
                            solidStartButton.textContent = formatTime(start);
                        }
                        if (solidEndInput && end) {
                            solidEndInput.value = end;
                            solidEndButton.textContent = formatTime(end);
                        }
                        if (solidHoursInput && solidMinutesInput) {
                            solidHoursInput.value = Math.floor(durationMinutes / 60);
                            solidMinutesInput.value = durationMinutes % 60;
                            syncSolidDuration();
                        }
                        solidForm.querySelectorAll('input[name="solid_type"]').forEach((input) => {
                            input.checked = input.value === solidType;
                        });
                        const qtyAmountSelect = solidForm.querySelector('[data-solid-qty-amount]');
                        const qtyUnitSelect = solidForm.querySelector('[data-solid-qty-unit]');
                        if (qtyAmountSelect) {
                            qtyAmountSelect.value = qtyAmount;
                        }
                        if (qtyUnitSelect) {
                            qtyUnitSelect.value = qtyUnit;
                        }
                        const menuTypeSelect = solidForm.querySelector('[data-solid-menu-type]');
                        if (menuTypeSelect) {
                            menuTypeSelect.value = menuType;
                        }
                        if (solidFoodItemInput) {
                            solidFoodItemInput.value = foodItem;
                        }
                        solidForm.querySelectorAll('input[name="solid_reaction"]').forEach((input) => {
                            input.checked = input.value === reaction;
                        });
                        if (solidNoteInput) {
                            if (note) {
                                solidNoteInput.value = note;
                            } else {
                                buildSolidNote();
                            }
                        }
                        const extraNoteField = solidForm.querySelector('[data-solid-note-extra]');
                        if (extraNoteField) {
                            extraNoteField.value = extraNote;
                        }
                        if (solidNoteTextarea && solidAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            solidNoteTextarea.classList.toggle('d-none', !hasExtra);
                            solidAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (solidPreview) {
                            solidPreview.innerHTML = '';
                            if (solidRemoveInputs) {
                                solidRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Solid attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (solidRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_solid_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        solidRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                solidPreview.appendChild(wrapper);
                            });
                        }
                        solidModal.show();
                    }
                    if (type === 'potty' && pottyModal && pottyForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const start = card.getAttribute('data-feed-start');
                        const end = card.getAttribute('data-feed-end');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const poo = card.getAttribute('data-feed-poo') === '1';
                        const pee = card.getAttribute('data-feed-pee') === '1';
                        const empty = card.getAttribute('data-feed-empty') === '1';
                        const accident = card.getAttribute('data-feed-accident') === '1';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        pottyForm.action = '{{ route('potties.update', 'POTTY_ID') }}'.replace('POTTY_ID',
                            id);
                        const methodInput = pottyForm.querySelector('[data-potty-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        pottyForm.querySelectorAll('input[name="potty_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (pottyDateInput && date) {
                            pottyDateInput.value = date;
                            pottyDateButton.textContent = date;
                        }
                        if (pottyStartInput && start) {
                            pottyStartInput.value = start;
                            pottyStartButton.textContent = formatTime(start);
                        }
                        if (pottyEndInput && end) {
                            pottyEndInput.value = end;
                            pottyEndButton.textContent = formatTime(end);
                        }
                        if (pottyHoursInput && pottyMinutesInput) {
                            pottyHoursInput.value = Math.floor(durationMinutes / 60);
                            pottyMinutesInput.value = durationMinutes % 60;
                            syncPottyDuration();
                        }
                        const pooInput = pottyForm.querySelector('input[name="potty_poo"]');
                        const peeInput = pottyForm.querySelector('input[name="potty_pee"]');
                        const emptyInput = pottyForm.querySelector('input[name="potty_empty"]');
                        const accidentInput = pottyForm.querySelector('input[name="potty_accident"]');
                        if (pooInput) {
                            pooInput.checked = poo;
                        }
                        if (peeInput) {
                            peeInput.checked = pee;
                        }
                        if (emptyInput) {
                            emptyInput.checked = empty;
                        }
                        if (accidentInput) {
                            accidentInput.checked = accident;
                        }
                        if (pottyNoteInput) {
                            if (note) {
                                pottyNoteInput.value = note;
                            } else {
                                buildPottyNote();
                            }
                        }
                        const extraNoteField = pottyForm.querySelector('[data-potty-note-extra]');
                        if (extraNoteField) {
                            extraNoteField.value = extraNote;
                        }
                        if (pottyNoteTextarea && pottyAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            pottyNoteTextarea.classList.toggle('d-none', !hasExtra);
                            pottyAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (pottyPreview) {
                            pottyPreview.innerHTML = '';
                            if (pottyRemoveInputs) {
                                pottyRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Potty attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (pottyRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_potty_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        pottyRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                pottyPreview.appendChild(wrapper);
                            });
                        }
                        pottyModal.show();
                    }
                    if (type === 'cup' && cupModal && cupForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const start = card.getAttribute('data-feed-start');
                        const end = card.getAttribute('data-feed-end');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const cupType = card.getAttribute('data-feed-cup-type') || 'milk';
                        const qty = card.getAttribute('data-feed-qty') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'oz';
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        cupForm.action = '{{ route('cups.update', 'CUP_ID') }}'.replace('CUP_ID', id);
                        const methodInput = cupForm.querySelector('[data-cup-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        await syncCupLabelsForRoom();
                        cupForm.querySelectorAll('input[name="cup_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (cupDateInput && date) {
                            cupDateInput.value = date;
                            cupDateButton.textContent = date;
                        }
                        if (cupStartInput && start) {
                            cupStartInput.value = start;
                            cupStartButton.textContent = formatTime(start);
                        }
                        if (cupEndInput && end) {
                            cupEndInput.value = end;
                            cupEndButton.textContent = formatTime(end);
                        }
                        if (cupHoursInput && cupMinutesInput) {
                            cupHoursInput.value = Math.floor(durationMinutes / 60);
                            cupMinutesInput.value = durationMinutes % 60;
                            syncCupDuration();
                        }
                        cupForm.querySelectorAll('input[name="cup_type"]').forEach((input) => {
                            input.checked = input.value === cupType;
                        });
                        const qtyInput = cupForm.querySelector('[data-cup-quantity]');
                        const unitSelect = cupForm.querySelector('[data-cup-unit]');
                        if (qtyInput) {
                            qtyInput.value = qty;
                        }
                        if (unitSelect) {
                            unitSelect.value = unit;
                        }
                        cupForm.querySelectorAll('input[name="cup_reaction"]').forEach((input) => {
                            input.checked = input.value === reaction;
                        });
                        if (cupNoteInput) {
                            if (note) {
                                cupNoteInput.value = note;
                            } else {
                                buildCupNote();
                            }
                        }
                        const extraNoteField = cupForm.querySelector('[data-cup-note-extra]');
                        if (extraNoteField) {
                            extraNoteField.value = extraNote;
                        }
                        if (cupNoteTextarea && cupAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            cupNoteTextarea.classList.toggle('d-none', !hasExtra);
                            cupAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (cupPreview) {
                            cupPreview.innerHTML = '';
                            if (cupRemoveInputs) {
                                cupRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Cup attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (cupRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_cup_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        cupRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                cupPreview.appendChild(wrapper);
                            });
                        }
                        cupModal.show();
                    }
                    if (type === 'health' && healthModal && healthForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const healthTypes = (card.getAttribute('data-feed-health-type') || '')
                            .split(',')
                            .map((value) => value.trim())
                            .filter(Boolean);
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const staffOnly = card.getAttribute('data-feed-staff-only') === '1';
                        const privateNotes = card.getAttribute('data-feed-private-notes') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        healthForm.action = '{{ route('healths.update', 'HEALTH_ID') }}'.replace(
                            'HEALTH_ID', id);
                        const methodInput = healthForm.querySelector('[data-health-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        await syncHealthLabelsForRoom();
                        healthForm.querySelectorAll('input[name="health_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (healthDateInput && date) {
                            healthDateInput.value = date;
                            healthDateButton.textContent = date;
                        }
                        if (healthTimeInput && time) {
                            healthTimeInput.value = time;
                            healthTimeButton.textContent = formatTime(time);
                        }
                        healthForm.querySelectorAll('input[name="health_type[]"], input[name="health_type"]').forEach((input) => {
                            input.checked = healthTypes.includes(input.value);
                        });
                        if (healthNoteInput) {
                            if (note) {
                                healthNoteInput.value = note;
                            } else {
                                buildHealthNote();
                            }
                        }
                        if (healthNoteExtra) {
                            healthNoteExtra.value = extraNote;
                        }
                        if (healthNoteTextarea && healthAddNote) {
                            const hasExtra = extraNote.trim().length > 0;
                            healthNoteTextarea.classList.toggle('d-none', !hasExtra);
                            healthAddNote.classList.toggle('d-none', hasExtra);
                        }
                        const staffOnlyInput = healthForm.querySelector('input[name="health_staff_only"]');
                        if (staffOnlyInput) {
                            staffOnlyInput.checked = staffOnly;
                        }
                        if (healthPrivateNotes) {
                            healthPrivateNotes.value = privateNotes;
                        }
                        if (healthPreview) {
                            healthPreview.innerHTML = '';
                            if (healthRemoveInputs) {
                                healthRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Health attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (healthRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_health_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        healthRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                healthPreview.appendChild(wrapper);
                            });
                        }
                        healthModal.show();
                    }
                    if (type === 'temperature' && tempModal && tempForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const value = card.getAttribute('data-feed-value') || '95.0';
                        const unit = (card.getAttribute('data-feed-unit') || 'f').toLowerCase();
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const staffOnly = card.getAttribute('data-feed-staff-only') === '1';
                        const privateNotes = card.getAttribute('data-feed-private-notes') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        tempForm.action = '{{ route('temperatures.update', 'TEMP_ID') }}'.replace(
                            'TEMP_ID', id);
                        const methodInput = tempForm.querySelector('[data-temperature-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        tempForm.querySelectorAll('input[name="temperature_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (tempDateInput && date) {
                            tempDateInput.value = date;
                            tempDateButton.textContent = date;
                        }
                        if (tempTimeInput && time) {
                            tempTimeInput.value = time;
                            tempTimeButton.textContent = formatTime(time);
                        }
                        if (tempMainSelect && tempDecimalSelect) {
                            const [main, decimal] = value.split('.');
                            if (unit === 'c') {
                                buildTempOptions(35, 48);
                            } else {
                                buildTempOptions(95, 112);
                            }
                            tempMainSelect.value = main || tempMainSelect.value;
                            tempDecimalSelect.value = decimal || '0';
                        }
                        const unitInput = tempForm.querySelector(
                            `input[name="temperature_unit"][value="${unit}"]`);
                        if (unitInput) {
                            unitInput.checked = true;
                        }
                        if (tempNoteInput) {
                            if (note) {
                                tempNoteInput.value = note;
                            } else {
                                updateTempNote();
                            }
                        }
                        if (tempValueInput) {
                            tempValueInput.value = value;
                        }
                        if (tempNoteExtra) {
                            tempNoteExtra.value = extraNote;
                        }
                        if (tempNoteTextarea && tempAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            tempNoteTextarea.classList.toggle('d-none', !hasExtra);
                            tempAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        const staffOnlyInput = tempForm.querySelector(
                            'input[name="temperature_staff_only"]');
                        if (staffOnlyInput) {
                            staffOnlyInput.checked = staffOnly;
                        }
                        if (tempPrivateNotes) {
                            tempPrivateNotes.value = privateNotes;
                        }
                        if (tempPreview) {
                            tempPreview.innerHTML = '';
                            if (tempRemoveInputs) {
                                tempRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Temperature attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (tempRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_temperature_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        tempRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                tempPreview.appendChild(wrapper);
                            });
                        }
                        tempModal.show();
                    }
                    if (type === 'medicine' && medicineModal && medicineForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const medicineName = card.getAttribute('data-feed-medicine') || '';
                        const qty = card.getAttribute('data-feed-qty') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'teaspoon(s)';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        medicineForm.action = '{{ route('medicines.update', 'MEDICINE_ID') }}'.replace(
                            'MEDICINE_ID', id);
                        const methodInput = medicineForm.querySelector('[data-medicine-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        medicineForm.querySelectorAll('input[name="medicine_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (medicineDateInput && date) {
                            medicineDateInput.value = date;
                            medicineDateButton.textContent = date;
                        }
                        if (medicineTimeInput && time) {
                            medicineTimeInput.value = time;
                            medicineTimeButton.textContent = formatTime(time);
                        }
                        const nameInput = medicineForm.querySelector('[data-medicine-name]');
                        if (nameInput) {
                            nameInput.value = medicineName;
                        }
                        const qtyInput = medicineForm.querySelector('[data-medicine-quantity]');
                        const unitSelect = medicineForm.querySelector('[data-medicine-unit]');
                        if (qtyInput) {
                            qtyInput.value = qty;
                        }
                        if (unitSelect) {
                            unitSelect.value = unit;
                        }
                        if (medicineNoteExtra) {
                            medicineNoteExtra.value = extraNote;
                        }
                        if (medicineNoteTextarea && medicineAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            medicineNoteTextarea.classList.toggle('d-none', !hasExtra);
                            medicineAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (medicinePreview) {
                            medicinePreview.innerHTML = '';
                            if (medicineRemoveInputs) {
                                medicineRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Medicine attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (medicineRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_medicine_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        medicineRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                medicinePreview.appendChild(wrapper);
                            });
                        }
                        medicineModal.show();
                    }
                    if (type === 'medicine_reminder' && medicineReminderModal && medicineReminderForm) {
                        const id = card.getAttribute('data-feed-id');
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const daily = card.getAttribute('data-feed-daily') === '1';
                        const repeat = card.getAttribute('data-feed-repeat') || (daily ? 'daily' : 'once');
                        const medicineName = card.getAttribute('data-feed-medicine') || '';
                        const qty = card.getAttribute('data-feed-qty') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'teaspoon(s)';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        medicineReminderForm.action =
                            '{{ route('medicine-reminders.update', 'REMINDER_ID') }}'
                            .replace('REMINDER_ID', id);
                        const methodInput = medicineReminderForm.querySelector(
                            '[data-medicine-reminder-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        if (medicineReminderDateInput && date) {
                            medicineReminderDateInput.value = date;
                            if (medicineReminderDateButton) {
                                medicineReminderDateButton.textContent = date;
                            }
                        }
                        if (medicineReminderTimeInput && time) {
                            medicineReminderTimeInput.value = time;
                        }
                        // Keep the reminder's children when it is edited.
                        window.setMedicineReminderChildren?.(
                            (card.getAttribute('data-feed-children') || '').split(',').filter(Boolean));
                        const nameInput = medicineReminderForm.querySelector(
                            '[data-medicine-reminder-name]');
                        if (nameInput) {
                            nameInput.value = medicineName;
                        }
                        const qtyInput = medicineReminderForm.querySelector(
                            '[data-medicine-reminder-quantity]');
                        const unitSelect = medicineReminderForm.querySelector(
                            '[data-medicine-reminder-unit]');
                        if (qtyInput) {
                            qtyInput.value = qty;
                        }
                        if (unitSelect) {
                            unitSelect.value = unit;
                        }
                        if (medicineReminderDailyInput) {
                            medicineReminderDailyInput.checked = daily;
                        }
                        if (medicineReminderRepeatSelect) {
                            medicineReminderRepeatSelect.value = repeat;
                        }
                        if (medicineReminderNoteExtra) {
                            medicineReminderNoteExtra.value = extraNote;
                        }
                        if (medicineReminderNoteTextarea && medicineReminderAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            medicineReminderNoteTextarea.classList.toggle('d-none', !hasExtra);
                            medicineReminderAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (medicineReminderPreview) {
                            medicineReminderPreview.innerHTML = '';
                            if (medicineReminderRemoveInputs) {
                                medicineReminderRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Medicine reminder attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (medicineReminderRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_medicine_reminder_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        medicineReminderRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                medicineReminderPreview.appendChild(wrapper);
                            });
                        }
                        medicineReminderModal.show();
                    }
                    if (type === 'vaccine' && vaccineModal && vaccineForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const vaccineName = card.getAttribute('data-feed-vaccine') || '';
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        vaccineForm.action = '{{ route('vaccines.update', 'VACCINE_ID') }}'.replace(
                            'VACCINE_ID', id);
                        const methodInput = vaccineForm.querySelector('[data-vaccine-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        vaccineForm.querySelectorAll('input[name="vaccine_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (vaccineDateInput && date) {
                            vaccineDateInput.value = date;
                            vaccineDateButton.textContent = date;
                        }
                        if (vaccineTimeInput && time) {
                            vaccineTimeInput.value = time;
                            vaccineTimeButton.textContent = formatTime(time);
                        }
                        const vaccineSelect = vaccineForm.querySelector('[data-vaccine-name]');
                        if (vaccineSelect) {
                            vaccineSelect.value = vaccineName;
                        }
                        vaccineForm.querySelectorAll('input[name="vaccine_reaction"]').forEach((input) => {
                            input.checked = input.value === reaction;
                        });
                        if (vaccineNoteInput) {
                            vaccineNoteInput.value = note;
                        }
                        if (vaccineNoteExtra) {
                            vaccineNoteExtra.value = extraNote;
                        }
                        if (vaccineNoteTextarea && vaccineAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            vaccineNoteTextarea.classList.toggle('d-none', !hasExtra);
                            vaccineAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (vaccinePreview) {
                            vaccinePreview.innerHTML = '';
                            if (vaccineRemoveInputs) {
                                vaccineRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Vaccine attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (vaccineRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_vaccine_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        vaccineRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                vaccinePreview.appendChild(wrapper);
                            });
                        }
                        vaccineModal.show();
                    }
                    if (type === 'doctor_visit' && doctorVisitModal && doctorVisitForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const doctor = card.getAttribute('data-feed-doctor') || '';
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const notes = card.getAttribute('data-feed-notes') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        doctorVisitForm.action = '{{ route('doctor-visits.update', 'DOCTOR_ID') }}'
                            .replace('DOCTOR_ID', id);
                        const methodInput = doctorVisitForm.querySelector('[data-doctor-visit-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        doctorVisitForm.querySelectorAll('input[name="doctor_visit_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (doctorVisitDateInput && date) {
                            doctorVisitDateInput.value = date;
                            doctorVisitDateButton.textContent = date;
                        }
                        if (doctorVisitTimeInput && time) {
                            doctorVisitTimeInput.value = time;
                            doctorVisitTimeButton.textContent = formatTime(time);
                        }
                        const doctorInput = doctorVisitForm.querySelector('[data-doctor-visit-doctor]');
                        if (doctorInput) {
                            doctorInput.value = doctor;
                        }
                        const notesInput = doctorVisitForm.querySelector('[data-doctor-visit-notes]');
                        if (notesInput) {
                            notesInput.value = notes;
                        }
                        doctorVisitForm.querySelectorAll('input[name="doctor_visit_reaction"]').forEach((
                            input) => {
                            input.checked = input.value === reaction;
                        });
                        if (doctorVisitPreview) {
                            doctorVisitPreview.innerHTML = '';
                            if (doctorVisitRemoveInputs) {
                                doctorVisitRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'GP visit attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (doctorVisitRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_doctor_visit_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        doctorVisitRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                doctorVisitPreview.appendChild(wrapper);
                            });
                        }
                        doctorVisitModal.show();
                    }
                    if (type === 'height' && heightModal && heightForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const value = card.getAttribute('data-feed-value') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'ft/in';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        heightForm.action = '{{ route('heights.update', 'HEIGHT_ID') }}'.replace(
                            'HEIGHT_ID', id);
                        const methodInput = heightForm.querySelector('[data-height-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        heightForm.querySelectorAll('input[name="height_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (heightDateInput && date) {
                            heightDateInput.value = date;
                            heightDateButton.textContent = date;
                        }
                        if (heightTimeInput && time) {
                            heightTimeInput.value = time;
                            heightTimeButton.textContent = formatTime(time);
                        }
                        const unitInput = heightForm.querySelector(
                            `input[name="height_unit"][value="${unit}"]`);
                        if (unitInput) {
                            unitInput.checked = true;
                        }
                        resetHeightUnits();
                        if (heightValueInput) {
                            heightValueInput.value = value;
                        }
                        if (heightNoteInput) {
                            heightNoteInput.value = note;
                            heightNoteInput.setAttribute('readonly', 'readonly');
                        }
                        if (heightNoteExtra) {
                            heightNoteExtra.value = extraNote;
                        }
                        if (heightNoteTextarea && heightAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            heightNoteTextarea.classList.toggle('d-none', !hasExtra);
                            heightAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (value && heightMainSelect && heightMidSelect && heightDecimalSelect) {
                            if (unit === 'ft/in') {
                                const match = value.match(/(\d+)\s*ft\s*(\d+)(?:\.(\d))?/i);
                                heightMainSelect.value = match?.[1] || '0';
                                heightMidSelect.value = match?.[2] || '0';
                                heightDecimalSelect.value = match?.[3] || '0';
                            } else if (unit === 'inch') {
                                const match = value.match(/(\d+)\.(\d)(\d)\s*inch/i);
                                heightMainSelect.value = match?.[1] || '0';
                                heightMidSelect.value = match?.[2] || '0';
                                heightDecimalSelect.value = match?.[3] || '0';
                            } else {
                                const match = value.match(/(\d+)\.(\d)(\d)\s*cm/i);
                                heightMainSelect.value = match?.[1] || '0';
                                heightMidSelect.value = match?.[2] || '0';
                                heightDecimalSelect.value = match?.[3] || '0';
                            }
                            updateHeightValue();
                        }
                        if (heightPreview) {
                            heightPreview.innerHTML = '';
                            if (heightRemoveInputs) {
                                heightRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Height attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (heightRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_height_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        heightRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                heightPreview.appendChild(wrapper);
                            });
                        }
                        heightModal.show();
                    }
                    if (type === 'weight' && weightModal && weightForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const value = card.getAttribute('data-feed-value') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'lbs';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        weightForm.action = '{{ route('weights.update', 'WEIGHT_ID') }}'.replace(
                            'WEIGHT_ID', id);
                        const methodInput = weightForm.querySelector('[data-weight-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        weightForm.querySelectorAll('input[name="weight_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (weightDateInput && date) {
                            weightDateInput.value = date;
                            weightDateButton.textContent = date;
                        }
                        if (weightTimeInput && time) {
                            weightTimeInput.value = time;
                            weightTimeButton.textContent = formatTime(time);
                        }
                        const unitInput = weightForm.querySelector(
                            `input[name="weight_unit"][value="${unit}"]`);
                        if (unitInput) {
                            unitInput.checked = true;
                        }
                        resetWeightUnits();
                        if (weightValueInput) {
                            weightValueInput.value = value;
                        }
                        if (weightNoteInput) {
                            weightNoteInput.value = note;
                            weightNoteInput.setAttribute('readonly', 'readonly');
                        }
                        if (weightNoteExtra) {
                            weightNoteExtra.value = extraNote;
                        }
                        if (weightNoteTextarea && weightAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            weightNoteTextarea.classList.toggle('d-none', !hasExtra);
                            weightAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (value && weightMainSelect && weightMidSelect && weightDecimalSelect) {
                            if (unit === 'lbs/oz') {
                                const match = value.match(/(\d+)\s*lbs\s*(\d+)\s*oz/i);
                                weightMainSelect.value = match?.[1] || '0';
                                weightMidSelect.value = match?.[2] || '0';
                                weightDecimalSelect.value = '0';
                            } else if (unit === 'kg') {
                                const match = value.match(/(\d+)\.(\d)(\d)\s*kg/i);
                                weightMainSelect.value = match?.[1] || '0';
                                weightMidSelect.value = match?.[2] || '0';
                                weightDecimalSelect.value = match?.[3] || '0';
                            } else {
                                const match = value.match(/(\d+)\.(\d)(\d)\s*lbs/i);
                                weightMainSelect.value = match?.[1] || '0';
                                weightMidSelect.value = match?.[2] || '0';
                                weightDecimalSelect.value = match?.[3] || '0';
                            }
                            updateWeightValue();
                        }
                        if (weightPreview) {
                            weightPreview.innerHTML = '';
                            if (weightRemoveInputs) {
                                weightRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Weight attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (weightRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_weight_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        weightRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                weightPreview.appendChild(wrapper);
                            });
                        }
                        weightModal.show();
                    }
                    if (type === 'head_size' && headSizeModal && headSizeForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const value = card.getAttribute('data-feed-value') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'inch';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);
                        headSizeForm.action = '{{ route('head-sizes.update', 'HEAD_ID') }}'.replace(
                            'HEAD_ID', id);
                        const methodInput = headSizeForm.querySelector('[data-head-size-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }
                        headSizeForm.querySelectorAll('input[name="head_size_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (headSizeDateInput && date) {
                            headSizeDateInput.value = date;
                            headSizeDateButton.textContent = date;
                        }
                        if (headSizeTimeInput && time) {
                            headSizeTimeInput.value = time;
                            headSizeTimeButton.textContent = formatTime(time);
                        }
                        const unitInput = headSizeForm.querySelector(
                            `input[name="head_size_unit"][value="${unit}"]`);
                        if (unitInput) {
                            unitInput.checked = true;
                        }
                        resetHeadSizeUnits();
                        if (headSizeValueInput) {
                            headSizeValueInput.value = value;
                        }
                        if (headSizeNoteInput) {
                            headSizeNoteInput.value = note;
                            headSizeNoteInput.setAttribute('readonly', 'readonly');
                        }
                        if (headSizeNoteExtra) {
                            headSizeNoteExtra.value = extraNote;
                        }
                        if (headSizeNoteTextarea && headSizeAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            headSizeNoteTextarea.classList.toggle('d-none', !hasExtra);
                            headSizeAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (value && headSizeMainSelect && headSizeMidSelect && headSizeDecimalSelect) {
                            const match = value.match(/(\d+)\.(\d)(\d)\s*(inch|cm)/i);
                            headSizeMainSelect.value = match?.[1] || '0';
                            headSizeMidSelect.value = match?.[2] || '0';
                            headSizeDecimalSelect.value = match?.[3] || '0';
                            updateHeadSizeValue();
                        }
                        if (headSizePreview) {
                            headSizePreview.innerHTML = '';
                            if (headSizeRemoveInputs) {
                                headSizeRemoveInputs.innerHTML = '';
                            }
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Head size attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (headSizeRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_head_size_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        headSizeRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                headSizePreview.appendChild(wrapper);
                            });
                        }
                        headSizeModal.show();
                    }
                    if (type === 'teething' && teethingModal && teethingForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const toothKey = card.getAttribute('data-feed-tooth-key') || '';
                        const toothLabel = card.getAttribute('data-feed-tooth-label') || 'Tooth';
                        const erupted = card.getAttribute('data-feed-erupted') === '1';
                        const lost = card.getAttribute('data-feed-lost') === '1';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        teethingForm.action = '{{ route('teethings.update', 'TEETHING_ID') }}'.replace(
                            'TEETHING_ID', id);
                        if (teethingMethodInput) {
                            teethingMethodInput.value = 'PUT';
                        }
                        teethingForm.querySelectorAll('input[name="teething_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (teethingDateInput && date) {
                            teethingDateInput.value = date;
                        }
                        if (teethingTimeInput && time) {
                            teethingTimeInput.value = time;
                        }
                        if (teethingToothKeyInput) {
                            teethingToothKeyInput.value = toothKey;
                        }
                        if (teethingToothLabelInput) {
                            teethingToothLabelInput.value = toothLabel;
                        }
                        if (teethingName) {
                            teethingName.textContent = toothLabel;
                        }
                        const eruptedInput = teethingForm.querySelector('#teethingErupted');
                        if (eruptedInput) {
                            eruptedInput.checked = erupted;
                        }
                        const lostInput = teethingForm.querySelector('#teethingLost');
                        if (lostInput) {
                            lostInput.checked = lost;
                        }
                        if (teethingNoteExtra) {
                            teethingNoteExtra.value = extraNote;
                        }
                        if (teethingNoteTextarea && teethingAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            teethingNoteTextarea.classList.toggle('d-none', !hasExtra);
                            teethingAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (teethingPreview) {
                            teethingPreview.innerHTML = '';
                            if (teethingRemoveInputs) {
                                teethingRemoveInputs.innerHTML = '';
                            }
                            const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                                Boolean);
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Teething attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (teethingRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_teething_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        teethingRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                teethingPreview.appendChild(wrapper);
                            });
                        }
                        ensureTeethingDateTime();
                        setTeethingDetailMode(true);
                        teethingModal.show();
                    }
                    if (type === 'mood' && moodModal && moodForm) {
                        const id = card.getAttribute('data-feed-id');
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const moodType = card.getAttribute('data-feed-mood-type') || 'happy';
                        const reaction = card.getAttribute('data-feed-reaction') || 'happy';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';

                        moodForm.action = '{{ route('moods.update', 'MOOD_ID') }}'.replace('MOOD_ID', id);
                        if (moodMethodInput) {
                            moodMethodInput.value = 'PUT';
                        }
                        await syncMoodLabelsForRoom();
                        if (moodDateInput && date) {
                            moodDateInput.value = date;
                            if (moodDateButton) {
                                moodDateButton.textContent = date;
                            }
                        }
                        if (moodTimeInput && time) {
                            moodTimeInput.value = time;
                            if (moodTimeButton) {
                                moodTimeButton.textContent = formatTime(time);
                            }
                        }

                        if (moodHours && moodMinutes) {
                            moodHours.value = Math.floor(durationMinutes / 60);
                            moodMinutes.value = durationMinutes % 60;
                            syncMoodDuration();
                        }

                        moodForm.querySelectorAll('input[name="mood_type"]').forEach((input) => {
                            input.checked = input.value === moodType;
                        });
                        moodForm.querySelectorAll('input[name="mood_reaction"]').forEach((input) => {
                            input.checked = input.value === reaction;
                        });

                        if (moodNoteInput) {
                            moodNoteInput.value = note || moodNoteInput.value;
                        }
                        if (moodNoteExtra) {
                            moodNoteExtra.value = extraNote;
                        }
                        if (moodNoteTextarea && moodAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            moodNoteTextarea.classList.toggle('d-none', !hasExtra);
                            moodAddNoteButton.classList.toggle('d-none', hasExtra);
                        }

                        if (moodPreview) {
                            moodPreview.innerHTML = '';
                            if (moodRemoveInputs) {
                                moodRemoveInputs.innerHTML = '';
                            }
                            const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                                Boolean);
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Mood attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (moodRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_mood_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        moodRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                moodPreview.appendChild(wrapper);
                            });
                        }

                        buildMoodNote();
                        moodModal.show();
                    }
                    if (type === 'milestone' && milestoneModal && milestoneForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const milestoneType = card.getAttribute('data-feed-milestone-type') || 'born';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const portfolio = card.getAttribute('data-feed-portfolio') === '1';

                        milestoneForm.action = '{{ route('milestones.update', 'MILESTONE_ID') }}'.replace(
                            'MILESTONE_ID', id);
                        if (milestoneMethodInput) {
                            milestoneMethodInput.value = 'PUT';
                        }
                        await syncMilestoneLabelsForRoom();
                        milestoneForm.querySelectorAll('input[name="milestone_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (milestoneDateInput && date) {
                            milestoneDateInput.value = date;
                            if (milestoneDateButton) {
                                milestoneDateButton.textContent = date;
                            }
                        }
                        if (milestoneTimeInput && time) {
                            milestoneTimeInput.value = time;
                            if (milestoneTimeButton) {
                                milestoneTimeButton.textContent = formatTime(time);
                            }
                        }
                        if (milestoneHours && milestoneMinutes) {
                            milestoneHours.value = Math.floor(durationMinutes / 60);
                            milestoneMinutes.value = durationMinutes % 60;
                            syncMilestoneDuration();
                        }
                        milestoneForm.querySelectorAll('input[name="milestone_type"]').forEach((input) => {
                            input.checked = input.value === milestoneType;
                        });
                        if (milestoneNoteInput) {
                            milestoneNoteInput.value = note || milestoneNoteInput.value;
                        }
                        if (milestoneNoteExtra) {
                            milestoneNoteExtra.value = extraNote;
                        }
                        if (milestoneNoteTextarea && milestoneAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            milestoneNoteTextarea.classList.toggle('d-none', !hasExtra);
                            milestoneAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        if (milestonePortfolio) {
                            milestonePortfolio.checked = portfolio;
                        }
                        if (milestonePreview) {
                            milestonePreview.innerHTML = '';
                            if (milestoneRemoveInputs) {
                                milestoneRemoveInputs.innerHTML = '';
                            }
                            const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                                Boolean);
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Milestone attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (milestoneRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_milestone_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        milestoneRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                milestonePreview.appendChild(wrapper);
                            });
                        }
                        buildMilestoneNote();
                        milestoneModal.show();
                    }
                    if (type === 'document' && documentModal && documentForm) {
                        hideDocumentError();
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const title = card.getAttribute('data-feed-title') || '';
                        const notes = card.getAttribute('data-feed-notes') || '';
                        const fileName = card.getAttribute('data-feed-file-name') || '';
                        documentForm.action = '{{ route('documents.update', 'DOCUMENT_ID') }}'.replace(
                            'DOCUMENT_ID', id);
                        if (documentMethodInput) {
                            documentMethodInput.value = 'PUT';
                        }
                        documentForm.querySelectorAll('input[name="document_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (documentDateInput && date) {
                            documentDateInput.value = date;
                            if (documentDateButton) {
                                documentDateButton.textContent = date;
                            }
                        }
                        if (documentTimeInput && time) {
                            documentTimeInput.value = time;
                            if (documentTimeButton) {
                                documentTimeButton.textContent = formatTime(time);
                            }
                        }
                        if (documentTitle) {
                            documentTitle.value = title;
                        }
                        if (documentNotes) {
                            documentNotes.value = notes;
                        }
                        if (documentFileName) {
                            documentFileName.textContent = fileName ? `Current: ${fileName}` : '';
                        }
                        documentModal.show();
                    }
                    if (type === 'incident_report' && incidentModal && incidentForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const title = card.getAttribute('data-feed-title') || '';
                        const notes = card.getAttribute('data-feed-notes') || '';
                        const staffOnly = card.getAttribute('data-feed-staff-only') === '1';
                        const privateNotes = card.getAttribute('data-feed-private-notes') || '';

                        incidentForm.action = '{{ route('incident-reports.update', 'INCIDENT_ID') }}'
                            .replace('INCIDENT_ID', id);
                        if (incidentMethodInput) {
                            incidentMethodInput.value = 'PUT';
                        }
                        incidentForm.querySelectorAll('input[name="incident_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (incidentDateInput && date) {
                            incidentDateInput.value = date;
                            if (incidentDateButton) {
                                incidentDateButton.textContent = date;
                            }
                        }
                        if (incidentTimeInput && time) {
                            incidentTimeInput.value = time;
                            if (incidentTimeButton) {
                                incidentTimeButton.textContent = formatTime(time);
                            }
                        }
                        if (incidentHours && incidentMinutes) {
                            incidentHours.value = Math.floor(durationMinutes / 60);
                            incidentMinutes.value = durationMinutes % 60;
                            syncIncidentDuration();
                        }
                        if (incidentTitle) {
                            incidentTitle.value = title;
                        }
                        if (incidentNotes) {
                            incidentNotes.value = notes;
                        }
                        if (incidentStaffOnly) {
                            incidentStaffOnly.checked = staffOnly;
                        }
                        if (incidentPrivateNotes) {
                            incidentPrivateNotes.value = privateNotes;
                        }

                        if (incidentPreview) {
                            incidentPreview.innerHTML = '';
                            if (incidentRemoveInputs) {
                                incidentRemoveInputs.innerHTML = '';
                            }
                            const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                                Boolean);
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Incident attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (incidentRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_incident_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        incidentRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                incidentPreview.appendChild(wrapper);
                            });
                        }

                        incidentModal.show();
                    }
                    if (type === 'need' && needModal && needForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const items = (card.getAttribute('data-feed-items') || '').split('|').filter(
                            Boolean);
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';

                        needForm.action = '{{ route('needs.update', 'NEED_ID') }}'.replace('NEED_ID', id);
                        if (needMethodInput) {
                            needMethodInput.value = 'PUT';
                        }
                        await syncNeedLabelsForRoom();
                        needForm.querySelectorAll('input[name="need_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        needForm.querySelectorAll('input[name="need_items[]"]').forEach((input) => {
                            input.checked = items.includes(input.value);
                        });
                        if (needNoteInput) {
                            needNoteInput.value = note;
                        }
                        if (needNoteExtra) {
                            needNoteExtra.value = extraNote;
                        }
                        if (needNoteTextarea && needAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            needNoteTextarea.classList.toggle('d-none', !hasExtra);
                            needAddNoteButton.classList.toggle('d-none', hasExtra);
                        }
                        // Recompute note from selected items to match "Need: Milk, Diapers" behavior.
                        if (typeof syncNeedNoteFromItems === 'function') {
                            syncNeedNoteFromItems();
                        }
                        needModal.show();
                    }
                    if (type === 'behavior' && behaviorModal && behaviorForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const allDay = card.getAttribute('data-feed-all-day') === '1';
                        const behaviorType = card.getAttribute('data-feed-behavior-type') || 'uh_oh';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const staffOnly = card.getAttribute('data-feed-staff-only') === '1';
                        const privateNotes = card.getAttribute('data-feed-private-notes') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);

                        behaviorForm.action = '{{ route('behaviors.update', 'BEHAVIOR_ID') }}'.replace(
                            'BEHAVIOR_ID', id);
                        if (behaviorMethodInput) {
                            behaviorMethodInput.value = 'PUT';
                        }
                        await syncBehaviorLabelsForRoom();

                        behaviorForm.querySelectorAll('input[name="behavior_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });

                        if (behaviorDateInput && date) {
                            behaviorDateInput.value = date;
                        }
                        if (behaviorAllDay) {
                            behaviorAllDay.checked = allDay;
                        }
                        if (behaviorTimeInput && time && !allDay) {
                            behaviorTimeInput.value = time;
                        }
                        toggleBehaviorAllDay();
                        ensureBehaviorDateTime();

                        behaviorForm.querySelectorAll('input[name="behavior_type"]').forEach((input) => {
                            input.checked = input.value === behaviorType;
                        });

                        if (behaviorNoteInput) {
                            behaviorNoteInput.value = note;
                        }
                        if (behaviorNoteExtra) {
                            behaviorNoteExtra.value = extraNote;
                        }
                        if (behaviorNoteTextarea && behaviorAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            behaviorNoteTextarea.classList.toggle('d-none', !hasExtra);
                            behaviorAddNoteButton.classList.toggle('d-none', hasExtra);
                        }

                        if (behaviorStaffOnly) {
                            behaviorStaffOnly.checked = staffOnly;
                        }
                        if (behaviorPrivateNotes) {
                            behaviorPrivateNotes.value = privateNotes;
                        }

                        if (behaviorPreview) {
                            behaviorPreview.innerHTML = '';
                        }
                        if (behaviorRemoveInputs) {
                            behaviorRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = behaviorForm.querySelector('.behavior-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (Array.isArray(images) && images.length && behaviorPreview) {
                            images.forEach((path) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                wrapper.dataset.path = path;
                                const img = document.createElement('img');
                                img.src = '{{ asset('public') }}/' + path;
                                img.alt = 'Behaviour attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (behaviorRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_behavior_images[]';
                                        input.value = path;
                                        behaviorRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                behaviorPreview.appendChild(wrapper);
                            });
                        }

                        buildBehaviorNote();
                        behaviorModal.show();
                    }
                    if (type === 'lesson' && lessonModal && lessonForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date') || '';
                        const time = card.getAttribute('data-feed-time') || '';
                        const untilTime = card.getAttribute('data-feed-until-time') || '';
                        const durationHours = card.getAttribute('data-feed-duration-hours') || '0';
                        const durationMinutes = card.getAttribute('data-feed-duration-minutes') || '0';
                        const title = card.getAttribute('data-feed-title') || '';
                        const notes = card.getAttribute('data-feed-notes') || '';
                        const staffOnly = card.getAttribute('data-feed-staff-only') === '1';
                        const fileName = card.getAttribute('data-feed-file-name') || '';

                        lessonForm.action = '{{ route('lessons.update', 'LESSON_ID') }}'.replace(
                            'LESSON_ID', id);
                        if (lessonMethodInput) {
                            lessonMethodInput.value = 'PUT';
                        }
                        lessonForm.querySelectorAll('input[name="lesson_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (lessonDateInput) {
                            lessonDateInput.value = date;
                        }
                        if (lessonTimeInput) {
                            lessonTimeInput.value = time;
                        }
                        if (lessonUntilInput) {
                            lessonUntilInput.value = untilTime;
                        }
                        if (lessonHoursInput) {
                            lessonHoursInput.value = durationHours;
                        }
                        if (lessonMinutesInput) {
                            lessonMinutesInput.value = durationMinutes;
                        }
                        if (lessonTitleInput) {
                            lessonTitleInput.value = title;
                        }
                        if (lessonNotesInput) {
                            lessonNotesInput.value = notes;
                        }
                        if (lessonStaffOnlyInput) {
                            lessonStaffOnlyInput.checked = staffOnly;
                        }
                        if (lessonFileInput) {
                            lessonFileInput.value = '';
                        }
                        if (lessonFileName) {
                            lessonFileName.textContent = fileName ? `Current file: ${fileName}` : '';
                        }
                        ensureLessonScheduleDefaults();
                        lessonModal.show();
                    }
                    if (type === 'name_to_face' && nameToFaceModal && nameToFaceForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date') || '';
                        const time = card.getAttribute('data-feed-time') || '';
                        const targetRoom = card.getAttribute('data-feed-target-room') === '1';
                        const targetPlayground = card.getAttribute('data-feed-target-playground') === '1';
                        const scope = card.getAttribute('data-feed-scope') || 'all';
                        const note = card.getAttribute('data-feed-note') || '';

                        nameToFaceForm.action = '{{ route('name-to-faces.update', 'ENTRY_ID') }}'.replace(
                            'ENTRY_ID', id);
                        if (nameToFaceMethodInput) {
                            nameToFaceMethodInput.value = 'PUT';
                        }
                        nameToFaceChildInputs.forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (nameToFaceDateInput) {
                            nameToFaceDateInput.value = date;
                        }
                        if (nameToFaceTimeInput) {
                            nameToFaceTimeInput.value = time;
                        }
                        const targetRoomInput = nameToFaceForm.querySelector(
                            '[data-name-to-face-target-room]');
                        if (targetRoomInput) {
                            targetRoomInput.checked = targetRoom;
                        }
                        const targetPlaygroundInput = nameToFaceForm.querySelector(
                            '[data-name-to-face-target-playground]');
                        if (targetPlaygroundInput) {
                            targetPlaygroundInput.checked = targetPlayground;
                        }
                        const noteInput = nameToFaceForm.querySelector('[data-name-to-face-note]');
                        if (noteInput) {
                            noteInput.value = note;
                        }
                        ensureNameToFaceScheduleDefaults();
                        applyNameToFaceScope(scope);
                        syncNameToFaceSelectedCount();
                        nameToFaceModal.show();
                    }
                    if (type === 'nursing' && nursingModal && nursingForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date') || '';
                        const time = card.getAttribute('data-feed-time') || '';
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const leftMinutes = parseInt(card.getAttribute('data-feed-left-minutes') || '0',
                            10);
                        const rightMinutes = parseInt(card.getAttribute('data-feed-right-minutes') || '0',
                            10);
                        const lastSide = card.getAttribute('data-feed-last-side') || '';
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);

                        nursingForm.action = '{{ route('nursings.update', 'NURSING_ID') }}'.replace(
                            'NURSING_ID', id);
                        if (nursingMethodInput) {
                            nursingMethodInput.value = 'PUT';
                        }
                        nursingForm.querySelectorAll('input[name="nursing_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (nursingDateInput) {
                            nursingDateInput.value = date;
                        }
                        if (nursingTimeInput) {
                            nursingTimeInput.value = time;
                        }
                        if (nursingHoursInput && nursingMinutesInput) {
                            nursingHoursInput.value = Math.floor(durationMinutes / 60);
                            nursingMinutesInput.value = durationMinutes % 60;
                        }
                        if (nursingLeftInput) {
                            nursingLeftInput.value = leftMinutes;
                        }
                        if (nursingRightInput) {
                            nursingRightInput.value = rightMinutes;
                        }
                        nursingForm.querySelectorAll('input[name="nursing_last_side"]').forEach((input) => {
                            input.checked = lastSide && input.value === lastSide;
                        });
                        nursingForm.querySelectorAll('input[name="nursing_reaction"]').forEach((input) => {
                            input.checked = reaction ? input.value === reaction : input.checked;
                        });

                        if (nursingNoteInput) {
                            nursingNoteInput.value = note || '';
                            if (!note) {
                                buildNursingNote();
                            }
                        }
                        if (nursingNoteExtra) {
                            nursingNoteExtra.value = extraNote;
                        }
                        if (nursingNoteTextarea && nursingAddNoteButton) {
                            const hasExtra = (extraNote || '').trim().length > 0;
                            nursingNoteTextarea.classList.toggle('d-none', !hasExtra);
                            nursingAddNoteButton.classList.toggle('d-none', hasExtra);
                        }

                        if (nursingPreview) {
                            nursingPreview.innerHTML = '';
                        }
                        if (nursingRemoveInputs) {
                            nursingRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = nursingForm.querySelector('.nursing-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (Array.isArray(images) && images.length && nursingPreview) {
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                wrapper.dataset.path = src;
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Nursing attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (nursingRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_nursing_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        nursingRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                nursingPreview.appendChild(wrapper);
                            });
                        }

                        ensureNursingScheduleDefaults();
                        nursingModal.show();
                    }
                    if (type === 'pumping' && pumpingModal && pumpingForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date') || '';
                        const time = card.getAttribute('data-feed-time') || '';
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const bottleLabel = card.getAttribute('data-feed-bottle-label') || '';
                        const volume = card.getAttribute('data-feed-volume') || '';
                        const unit = card.getAttribute('data-feed-unit') || 'oz';
                        const side = card.getAttribute('data-feed-side') || 'both';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);

                        pumpingForm.action = '{{ route('pumpings.update', 'PUMPING_ID') }}'.replace(
                            'PUMPING_ID', id);
                        if (pumpingMethodInput) {
                            pumpingMethodInput.value = 'PUT';
                        }
                        pumpingForm.querySelectorAll('input[name="pumping_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (pumpingDateInput) {
                            pumpingDateInput.value = date;
                        }
                        if (pumpingTimeInput) {
                            pumpingTimeInput.value = time;
                        }
                        if (pumpingHoursInput && pumpingMinutesInput) {
                            pumpingHoursInput.value = Math.floor(durationMinutes / 60);
                            pumpingMinutesInput.value = durationMinutes % 60;
                        }
                        if (pumpingBottleLabel) {
                            pumpingBottleLabel.value = bottleLabel;
                        }
                        if (pumpingVolume && volume) {
                            pumpingVolume.value = String(volume);
                        }
                        pumpingForm.querySelectorAll('input[name="pumping_side"]').forEach((input) => {
                            input.checked = input.value === side;
                        });

                        if (pumpingNoteInput) {
                            pumpingNoteInput.value = note || '';
                            if (note) {
                                pumpingNoteInput.dataset.manual = '1';
                            } else {
                                pumpingNoteInput.dataset.manual = '0';
                                buildPumpingNote();
                            }
                            pumpingNoteInput.setAttribute('readonly', 'readonly');
                        }
                        if (pumpingEditNoteButton) {
                            pumpingEditNoteButton.textContent = 'Edit';
                        }
                        if (pumpingNoteExtra) {
                            pumpingNoteExtra.value = extraNote;
                        }
                        if (pumpingNoteTextarea && pumpingAddNoteButton) {
                            const hasExtra = (extraNote || '').trim().length > 0;
                            pumpingNoteTextarea.classList.toggle('d-none', !hasExtra);
                            pumpingAddNoteButton.classList.toggle('d-none', hasExtra);
                        }

                        if (pumpingPreview) {
                            pumpingPreview.innerHTML = '';
                        }
                        if (pumpingRemoveInputs) {
                            pumpingRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = pumpingForm.querySelector('.pumping-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (Array.isArray(images) && images.length && pumpingPreview) {
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                wrapper.dataset.path = src;
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Pumping attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (pumpingRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_pumping_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        pumpingRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                pumpingPreview.appendChild(wrapper);
                            });
                        }

                        ensurePumpingScheduleDefaults();
                        pumpingModal.show();
                    }
                    if (type === 'bath' && bathModal && bathForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date') || '';
                        const time = card.getAttribute('data-feed-time') || '';
                        const durationMinutes = parseInt(card.getAttribute('data-feed-duration') || '0',
                            10);
                        const items = (card.getAttribute('data-feed-items') || '').split('|').filter(
                            Boolean);
                        const reaction = card.getAttribute('data-feed-reaction') || '';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);

                        bathForm.action = '{{ route('baths.update', 'BATH_ID') }}'.replace('BATH_ID', id);
                        if (bathMethodInput) {
                            bathMethodInput.value = 'PUT';
                        }
                        await syncBathLabelsForRoom();
                        bathForm.querySelectorAll('input[name="bath_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (bathDateInput) {
                            bathDateInput.value = date;
                        }
                        if (bathTimeInput) {
                            bathTimeInput.value = time;
                        }
                        if (bathHoursInput && bathMinutesInput) {
                            bathHoursInput.value = Math.floor(durationMinutes / 60);
                            bathMinutesInput.value = durationMinutes % 60;
                        }
                        bathForm.querySelectorAll('input[name="bath_items[]"]').forEach((input) => {
                            input.checked = items.includes(input.value);
                        });
                        bathForm.querySelectorAll('input[name="bath_reaction"]').forEach((input) => {
                            input.checked = reaction ? input.value === reaction : input.checked;
                        });
                        if (bathNoteInput) {
                            bathNoteInput.value = note || '';
                            if (!note) {
                                buildBathNote();
                            }
                        }
                        if (bathNoteExtra) {
                            bathNoteExtra.value = extraNote;
                        }
                        if (bathNoteTextarea && bathAddNoteButton) {
                            const hasExtra = (extraNote || '').trim().length > 0;
                            bathNoteTextarea.classList.toggle('d-none', !hasExtra);
                            bathAddNoteButton.classList.toggle('d-none', hasExtra);
                        }

                        if (bathPreview) {
                            bathPreview.innerHTML = '';
                        }
                        if (bathRemoveInputs) {
                            bathRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = bathForm.querySelector('.bath-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (Array.isArray(images) && images.length && bathPreview) {
                            images.forEach((src) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                wrapper.dataset.path = src;
                                const img = document.createElement('img');
                                img.src = src;
                                img.alt = 'Bath attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (bathRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_bath_images[]';
                                        input.value = src.replace(window.location.origin +
                                            '/public/uploads/', '').replace(
                                            '{{ asset('public/uploads/') }}', '');
                                        bathRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                bathPreview.appendChild(wrapper);
                            });
                        }

                        ensureBathScheduleDefaults();
                        bathModal.show();
                    }
                    if (type === 'observation' && observationModal && observationForm) {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date') || '';
                        const time = card.getAttribute('data-feed-time') || '';
                        const description = card.getAttribute('data-feed-description') || '';
                        const addToPortfolio = card.getAttribute('data-feed-add-to-portfolio') === '1';
                        const topics = (card.getAttribute('data-feed-topics') || '').split('|').filter(
                            Boolean);
                        const notes = card.getAttribute('data-feed-notes') || '';
                        const staffOnly = card.getAttribute('data-feed-staff-only') === '1';
                        const privateNotes = card.getAttribute('data-feed-private-notes') || '';
                        const images = (card.getAttribute('data-feed-images') || '').split('|').filter(
                            Boolean);

                        observationForm.action = '{{ route('observations.update', 'OBSERVATION_ID') }}'
                            .replace('OBSERVATION_ID', id);
                        if (observationMethodInput) {
                            observationMethodInput.value = 'PUT';
                        }
                        observationForm.querySelectorAll('input[name="observation_children[]"]').forEach((
                            input) => {
                            input.checked = children.includes(input.value);
                        });
                        if (observationDateInput) {
                            observationDateInput.value = date;
                        }
                        if (observationTimeInput) {
                            observationTimeInput.value = time;
                        }
                        if (observationDescriptionInput) {
                            observationDescriptionInput.value = description;
                        }
                        if (observationPortfolioInput) {
                            observationPortfolioInput.checked = addToPortfolio;
                        }
                        observationForm.querySelectorAll('input[name="observation_topics[]"]').forEach((
                            input) => {
                            input.checked = topics.includes(input.value);
                        });
                        if (observationNotesInput) {
                            observationNotesInput.value = notes;
                        }
                        if (observationStaffOnlyInput) {
                            observationStaffOnlyInput.checked = staffOnly;
                        }
                        if (observationPrivateNotesInput) {
                            observationPrivateNotesInput.value = privateNotes;
                        }

                        if (observationPreview) {
                            observationPreview.innerHTML = '';
                        }
                        if (observationRemoveInputs) {
                            observationRemoveInputs.innerHTML = '';
                        }
                        const hiddenWrap = observationForm.querySelector('.observation-hidden-inputs');
                        if (hiddenWrap) {
                            hiddenWrap.innerHTML = '';
                        }
                        if (Array.isArray(images) && images.length && observationPreview) {
                            images.forEach((path) => {
                                const wrapper = document.createElement('div');
                                wrapper.className = 'message-preview-item';
                                wrapper.dataset.path = path;
                                const img = document.createElement('img');
                                img.src = '{{ asset('public') }}/' + path;
                                img.alt = 'Observation attachment';
                                const remove = document.createElement('button');
                                remove.type = 'button';
                                remove.className = 'message-preview-remove';
                                remove.innerHTML = '&times;';
                                remove.addEventListener('click', () => {
                                    wrapper.remove();
                                    if (observationRemoveInputs) {
                                        const input = document.createElement('input');
                                        input.type = 'hidden';
                                        input.name = 'remove_observation_images[]';
                                        input.value = path;
                                        observationRemoveInputs.appendChild(input);
                                    }
                                });
                                wrapper.appendChild(img);
                                wrapper.appendChild(remove);
                                observationPreview.appendChild(wrapper);
                            });
                        }

                        ensureObservationScheduleDefaults();
                        observationModal.show();
                    }
                    if (type === 'sign') {
                        const id = card.getAttribute('data-feed-id');
                        const children = (card.getAttribute('data-feed-children') || '').split(',').filter(
                            Boolean);
                        const date = card.getAttribute('data-feed-date');
                        const time = card.getAttribute('data-feed-time');
                        const signType = card.getAttribute('data-feed-sign-type') || 'sign_in';
                        const note = card.getAttribute('data-feed-note') || '';
                        const extraNote = card.getAttribute('data-feed-extra-note') || '';
                        const signForm = getSignForm(signType);
                        const signModal = getSignModalInstance(signType);
                        if (!signForm || !signModal) {
                            return;
                        }

                        signForm.action = '{{ route('signs.update', 'SIGN_ID') }}'.replace('SIGN_ID', id);
                        const methodInput = signForm.querySelector('[data-sign-method]');
                        if (methodInput) {
                            methodInput.value = 'PUT';
                        }

                        signForm.querySelectorAll('input[name="sign_children[]"]').forEach((input) => {
                            input.checked = children.includes(input.value);
                        });

                        const signDateInput = signForm.querySelector('[data-sign-date-input]');
                        const signDateButton = signForm.querySelector('[data-sign-date]');
                        if (signDateInput) {
                            signDateInput.value = date || '';
                        }
                        if (signDateButton) {
                            signDateButton.textContent = formatNurseryTodayLabel(signDateInput?.value ||
                                '');
                        }

                        const signTimeInput = signForm.querySelector('[data-sign-time-input]');
                        const signTimeButton = signForm.querySelector('[data-sign-time]');
                        if (signTimeInput) {
                            signTimeInput.value = time || '';
                        }
                        if (signTimeButton) {
                            signTimeButton.textContent = formatTime(signTimeInput?.value || '');
                        }

                        const signTypeInput = signForm.querySelector('input[name="sign_type"]');
                        if (signTypeInput) {
                            signTypeInput.value = signType;
                        }

                        const signNoteInput = signForm.querySelector('[data-sign-note]');
                        if (signNoteInput) {
                            if (note) {
                                signNoteInput.value = note;
                            } else {
                                buildSignNote(signForm);
                            }
                        }

                        const extraNoteField = signForm.querySelector('[data-sign-note-extra]');
                        if (extraNoteField) {
                            extraNoteField.value = extraNote;
                        }

                        const signNoteTextarea = signForm.querySelector('[data-sign-note-textarea]');
                        const signAddNoteButton = signForm.querySelector('[data-sign-add-note]');
                        if (signNoteTextarea && signAddNoteButton) {
                            const hasExtra = extraNote.trim().length > 0;
                            signNoteTextarea.classList.toggle('d-none', !hasExtra);
                            signAddNoteButton.classList.toggle('d-none', hasExtra);
                        }

                        signModal.show();
                    }
                });
            }

            const supportedFeedDeleteTypes = new Set([
                'message', 'bottle', 'diaper', 'sleep', 'activity', 'sign', 'photo', 'diary',
                'solid', 'potty', 'cup', 'health', 'temperature', 'medicine',
                'medicine_reminder', 'vaccine', 'doctor_visit', 'height', 'weight', 'head_size',
                'teething', 'mood', 'milestone', 'document', 'incident_report', 'need',
                'behavior', 'lesson', 'observation', 'name_to_face', 'nursing', 'pumping',
                'bath'
            ]);

            const feedDeleteLabelMap = {
                message: 'message',
                bottle: 'bottle entry',
                diaper: 'nappy entry',
                sleep: 'sleep entry',
                activity: 'activity',
                sign: 'sign entry',
                photo: 'photo',
                diary: 'diary entry',
                solid: 'solid entry',
                potty: 'potty entry',
                cup: 'cup entry',
                health: 'health entry',
                temperature: 'temperature entry',
                medicine: 'medicine entry',
                medicine_reminder: 'medicine reminder',
                vaccine: 'vaccine entry',
                doctor_visit: 'GP visit entry',
                height: 'height entry',
                weight: 'weight entry',
                head_size: 'head size entry',
                teething: 'teething entry',
                mood: 'mood entry',
                milestone: 'milestone entry',
                document: 'document',
                incident_report: 'incident report',
                need: 'need',
                behavior: 'behaviour',
                lesson: 'lesson',
                observation: 'observation',
                name_to_face: 'name to face entry',
                nursing: 'nursing entry',
                pumping: 'pumping entry',
                bath: 'bath entry',
            };

            const resolveFeedDeleteUrl = (type, id) => type === 'message' ?
                '{{ route('messages.destroy', 'MESSAGE_ID') }}'.replace('MESSAGE_ID', id) :
                type === 'bottle' ?
                '{{ route('bottles.destroy', 'BOTTLE_ID') }}'.replace('BOTTLE_ID', id) :
                type === 'diaper' ?
                '{{ route('diapers.destroy', 'DIAPER_ID') }}'.replace('DIAPER_ID', id) :
                type === 'sleep' ?
                '{{ route('sleeps.destroy', 'SLEEP_ID') }}'.replace('SLEEP_ID', id) :
                type === 'sign' ?
                '{{ route('signs.destroy', 'SIGN_ID') }}'.replace('SIGN_ID', id) :
                type === 'photo' ?
                '{{ route('photos.destroy', 'PHOTO_ID') }}'.replace('PHOTO_ID', id) :
                type === 'diary' ?
                '{{ route('diaries.destroy', 'DIARY_ID') }}'.replace('DIARY_ID', id) :
                type === 'solid' ?
                '{{ route('solids.destroy', 'SOLID_ID') }}'.replace('SOLID_ID', id) :
                type === 'potty' ?
                '{{ route('potties.destroy', 'POTTY_ID') }}'.replace('POTTY_ID', id) :
                type === 'cup' ?
                '{{ route('cups.destroy', 'CUP_ID') }}'.replace('CUP_ID', id) :
                type === 'health' ?
                '{{ route('healths.destroy', 'HEALTH_ID') }}'.replace('HEALTH_ID', id) :
                type === 'temperature' ?
                '{{ route('temperatures.destroy', 'TEMP_ID') }}'.replace('TEMP_ID', id) :
                type === 'medicine' ?
                '{{ route('medicines.destroy', 'MEDICINE_ID') }}'.replace('MEDICINE_ID', id) :
                type === 'medicine_reminder' ?
                '{{ route('medicine-reminders.destroy', 'REMINDER_ID') }}'.replace('REMINDER_ID', id) :
                type === 'vaccine' ?
                '{{ route('vaccines.destroy', 'VACCINE_ID') }}'.replace('VACCINE_ID', id) :
                type === 'doctor_visit' ?
                '{{ route('doctor-visits.destroy', 'DOCTOR_ID') }}'.replace('DOCTOR_ID', id) :
                type === 'height' ?
                '{{ route('heights.destroy', 'HEIGHT_ID') }}'.replace('HEIGHT_ID', id) :
                type === 'weight' ?
                '{{ route('weights.destroy', 'WEIGHT_ID') }}'.replace('WEIGHT_ID', id) :
                type === 'head_size' ?
                '{{ route('head-sizes.destroy', 'HEAD_ID') }}'.replace('HEAD_ID', id) :
                type === 'teething' ?
                '{{ route('teethings.destroy', 'TEETHING_ID') }}'.replace('TEETHING_ID', id) :
                type === 'mood' ?
                '{{ route('moods.destroy', 'MOOD_ID') }}'.replace('MOOD_ID', id) :
                type === 'milestone' ?
                '{{ route('milestones.destroy', 'MILESTONE_ID') }}'.replace('MILESTONE_ID', id) :
                type === 'document' ?
                '{{ route('documents.destroy', 'DOCUMENT_ID') }}'.replace('DOCUMENT_ID', id) :
                type === 'incident_report' ?
                '{{ route('incident-reports.destroy', 'INCIDENT_ID') }}'.replace('INCIDENT_ID', id) :
                type === 'need' ?
                '{{ route('needs.destroy', 'NEED_ID') }}'.replace('NEED_ID', id) :
                type === 'behavior' ?
                '{{ route('behaviors.destroy', 'BEHAVIOR_ID') }}'.replace('BEHAVIOR_ID', id) :
                type === 'lesson' ?
                '{{ route('lessons.destroy', 'LESSON_ID') }}'.replace('LESSON_ID', id) :
                type === 'observation' ?
                '{{ route('observations.destroy', 'OBSERVATION_ID') }}'.replace('OBSERVATION_ID', id) :
                type === 'name_to_face' ?
                '{{ route('name-to-faces.destroy', 'ENTRY_ID') }}'.replace('ENTRY_ID', id) :
                type === 'nursing' ?
                '{{ route('nursings.destroy', 'NURSING_ID') }}'.replace('NURSING_ID', id) :
                type === 'pumping' ?
                '{{ route('pumpings.destroy', 'PUMPING_ID') }}'.replace('PUMPING_ID', id) :
                type === 'bath' ?
                '{{ route('baths.destroy', 'BATH_ID') }}'.replace('BATH_ID', id) :
                '{{ route('activities.destroy', 'ACTIVITY_ID') }}'.replace('ACTIVITY_ID', id);

            const handleFeedDeleteClick = async (event) => {
                const deleteButton = event.target.closest('[data-feed-delete]');
                if (!deleteButton) {
                    return false;
                }

                event.preventDefault();
                const card = deleteButton.closest('[data-feed-type]');
                if (!card) {
                    return true;
                }

                const type = card.getAttribute('data-feed-type');
                if (!supportedFeedDeleteTypes.has(type)) {
                    return true;
                }

                const id = card.getAttribute('data-feed-id');
                if (!id) {
                    return true;
                }

                const label = feedDeleteLabelMap[type] || 'entry';
                if (!confirm(`Are you sure? This ${label} will be deleted.`)) {
                    return true;
                }

                try {
                    const response = await fetch(resolveFeedDeleteUrl(type, id), {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                ?.getAttribute('content') || '',
                            'Accept': 'application/json',
                        },
                        body: new URLSearchParams({
                            _method: 'DELETE'
                        }),
                    });
                    if (!response.ok) {
                        return true;
                    }

                    refreshFeed(currentFeedPage);
                } catch (error) {
                    // No-op on failure.
                }

                return true;
            };

            if (feedContainer) {
                feedContainer.addEventListener('click', async (event) => {
                    const pageLink = event.target.closest('[data-feed-page]');
                    if (pageLink) {
                        event.preventDefault();
                        const page = parseInt(pageLink.getAttribute('data-feed-page') || '1', 10);
                        if (Number.isFinite(page) && page > 0) {
                            refreshFeed(page);
                        }
                        return;
                    }

                    await handleFeedDeleteClick(event);
                });
            }

            if (remindersContainer) {
                remindersContainer.addEventListener('click', async (event) => {
                    const stopSoundButton = event.target.closest('[data-reminder-stop-sound]');
                    if (stopSoundButton) {
                        event.preventDefault();
                        stopReminderSound();
                        return;
                    }

                    await handleFeedDeleteClick(event);
                });

                syncReminderAlertState();
            }

            // Reference layout controls: keep them wired to the existing dashboard behavior.
            const globalDashboardSearch = document.querySelector('[data-dashboard-global-search]');
            globalDashboardSearch?.addEventListener('input', () => {
                if (!childrenSearchInput) {
                    return;
                }

                childrenSearchInput.value = globalDashboardSearch.value;
                childrenSearchInput.dispatchEvent(new Event('input', { bubbles: true }));
            });

            document.querySelector('[data-reference-sign-in]')?.addEventListener('click', () => {
                const trigger = document.querySelector('[data-sign-in-trigger]');
                if (trigger) {
                    trigger.click();
                    return;
                }
                void openSignModal('sign_in');
            });
            document.querySelector('[data-reference-sign-out]')?.addEventListener('click', () => {
                const trigger = document.querySelector('[data-sign-out-trigger]');
                if (trigger) {
                    trigger.click();
                    return;
                }
                void openSignModal('sign_out');
            });
            document.querySelector('[data-dashboard-alert-summary]')?.addEventListener('click', () => {
                const alertLink = document.querySelector('[data-alert-view-all]');
                if (alertLink?.href) {
                    window.location.assign(alertLink.href);
                }
            });

            const childPanel = document.querySelector('[data-child-slideout]');
            const childPanelBackdrop = document.querySelector('[data-child-panel-backdrop]');
            const childPanelClose = childPanel?.querySelector('[data-child-panel-close]');
            const childPanelTabs = Array.from(childPanel?.querySelectorAll('[data-child-panel-tab]') || []);
            const childPanelPanels = Array.from(childPanel?.querySelectorAll('[data-child-panel-tab-panel]') || []);
            const childPanelActionGrid = childPanel?.querySelector('[data-child-panel-actions]');
            const childPanelTodayList = childPanel?.querySelector('[data-child-panel-today-list]');
            let activeChildCard = null;
            let childPanelCloseTimer = null;

            const setChildPanelTab = (tabName) => {
                childPanelTabs.forEach((tab) => {
                    const isActive = tab.dataset.childPanelTab === tabName;
                    tab.classList.toggle('is-active', isActive);
                    tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                childPanelPanels.forEach((panel) => {
                    panel.hidden = panel.dataset.childPanelTabPanel !== tabName;
                });
            };

            const setChildPanelText = (key, value) => {
                const target = childPanel?.querySelector(`[data-child-panel-detail="${key}"]`);
                if (target) {
                    target.textContent = value || '—';
                }
            };

            const childPanelFeedIcons = {
                sign: 'fa-solid fa-right-to-bracket',
                message: 'fa-regular fa-comment-dots',
                bottle: 'fa-solid fa-bottle-water',
                diaper: 'fa-solid fa-baby',
                sleep: 'fa-solid fa-moon',
                activity: 'fa-solid fa-wand-magic-sparkles',
                meal: 'fa-solid fa-utensils',
                solid: 'fa-solid fa-utensils',
                observation: 'fa-solid fa-eye',
                incident_report: 'fa-solid fa-triangle-exclamation',
                medicine: 'fa-solid fa-pills',
                need: 'fa-solid fa-hand-holding-heart',
            };

            const renderChildPanelTodayRecords = (card) => {
                if (!childPanelTodayList || !card) {
                    return;
                }

                const childId = String(card.dataset.childId || '').trim();
                const feedRecords = Array.from(document.querySelectorAll(
                    '[data-home-feed] .home-feed-card[data-feed-children]'
                )).filter((recordCard) => {
                    const recordChildIds = String(recordCard.dataset.feedChildren || '')
                        .split(',')
                        .map((id) => id.trim())
                        .filter(Boolean);
                    return childId && recordChildIds.includes(childId);
                });

                childPanelTodayList.replaceChildren();

                if (!feedRecords.length) {
                    const record = document.createElement('div');
                    record.className = 'nf-child-panel-record';
                    const icon = document.createElement('span');
                    icon.className = 'nf-child-panel-record-icon';
                    icon.innerHTML = '<i class="fa-regular fa-clock" aria-hidden="true"></i>';
                    const time = document.createElement('time');
                    time.textContent = card.dataset.childLastActionTime || 'Today';
                    const copy = document.createElement('div');
                    const title = document.createElement('strong');
                    title.textContent = card.dataset.childLastAction || 'No update';
                    const detail = document.createElement('small');
                    detail.textContent = card.querySelector('[data-child-status-label]')?.textContent?.trim() || 'No update';
                    copy.append(title, detail);
                    record.append(icon, time, copy);
                    childPanelTodayList.append(record);
                    return;
                }

                feedRecords.forEach((recordCard) => {
                    const type = recordCard.dataset.feedType || '';
                    const meta = recordCard.querySelector('.home-feed-meta')?.textContent?.trim() || '';
                    const title = recordCard.querySelector('.home-feed-title')?.textContent?.trim() || 'Record';
                    const record = document.createElement('div');
                    record.className = 'nf-child-panel-record';

                    const icon = document.createElement('span');
                    icon.className = 'nf-child-panel-record-icon';
                    icon.innerHTML = `<i class="${childPanelFeedIcons[type] || 'fa-regular fa-clock'}" aria-hidden="true"></i>`;

                    const time = document.createElement('time');
                    time.textContent = recordCard.dataset.feedTime ? formatTime(recordCard.dataset.feedTime) : 'Today';

                    const copy = document.createElement('div');
                    const titleNode = document.createElement('strong');
                    titleNode.textContent = title;
                    const detail = document.createElement('small');
                    detail.textContent = meta;
                    copy.append(titleNode, detail);
                    record.append(icon, time, copy);
                    childPanelTodayList.append(record);
                });
            };

            const populateChildPanel = (card) => {
                if (!childPanel || !card) {
                    return;
                }

                const name = card.dataset.childName || card.querySelector('.nf-child-name')?.textContent?.trim() || 'Child';
                const age = card.dataset.childAge || '—';
                const room = card.dataset.childRoom || 'No room';
                const photo = card.dataset.childPhoto || '';
                const status = card.querySelector('[data-child-status-label]')?.textContent?.trim() ||
                    (card.dataset.childStatus === 'present' ? 'Present' : 'Absent');
                const lastAction = card.dataset.childLastAction || 'No update';
                const lastActionTime = card.dataset.childLastActionTime || 'Today';
                const panelPhoto = childPanel.querySelector('[data-child-panel-photo]');
                const panelName = childPanel.querySelector('[data-child-panel-name]');
                const panelRoom = childPanel.querySelector('[data-child-panel-room]');
                const panelMeta = childPanel.querySelector('[data-child-panel-meta]');
                const panelPresence = childPanel.querySelector('[data-child-panel-presence]');
                const panelHeading = childPanel.querySelector('[data-child-panel-heading-name]');
                const panelStatus = childPanel.querySelector('[data-child-panel-status]');

                if (panelPhoto) {
                    panelPhoto.textContent = photo ? '' : name.charAt(0).toUpperCase();
                    panelPhoto.style.backgroundImage = photo ? `url("${photo}")` : '';
                }
                if (panelName) panelName.textContent = name;
                if (panelRoom) panelRoom.textContent = room;
                if (panelMeta) panelMeta.textContent = `Age ${age} | ${room}`;
                if (panelPresence) {
                    panelPresence.textContent = status;
                    panelPresence.classList.toggle('is-absent', status.toLowerCase() === 'absent');
                }
                if (panelHeading) panelHeading.textContent = name;
                if (panelStatus) panelStatus.textContent = `${status} · Last update ${lastActionTime}`;
                setChildPanelText('name', name);
                setChildPanelText('age', age);
                setChildPanelText('room', room);
                setChildPanelText('status', status);
                setChildPanelText('last-update', `${lastAction} · ${lastActionTime}`);

                renderChildPanelTodayRecords(card);
            };

            const openChildPanel = (card) => {
                if (!childPanel || !card) {
                    return;
                }

                activeChildCard = card;
                if (childPanelCloseTimer) {
                    window.clearTimeout(childPanelCloseTimer);
                    childPanelCloseTimer = null;
                }
                populateChildPanel(card);
                setChildPanelTab('actions');
                childPanel.hidden = false;
                if (childPanelBackdrop) childPanelBackdrop.hidden = false;
                childPanel.setAttribute('aria-hidden', 'false');
                document.body.classList.add('nf-child-panel-open');
                requestAnimationFrame(() => {
                    childPanel.classList.add('is-open');
                    childPanelBackdrop?.classList.add('is-open');
                });
            };

            const closeChildPanel = () => {
                if (!childPanel) {
                    return;
                }

                childPanel.classList.remove('is-open');
                childPanelBackdrop?.classList.remove('is-open');
                childPanel.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('nf-child-panel-open');
                childPanelCloseTimer = window.setTimeout(() => {
                    childPanel.hidden = true;
                    if (childPanelBackdrop) childPanelBackdrop.hidden = true;
                }, 260);
            };

            childPanelTabs.forEach((tab) => {
                tab.addEventListener('click', () => setChildPanelTab(tab.dataset.childPanelTab || 'actions'));
            });
            childPanelClose?.addEventListener('click', closeChildPanel);

            childPanelActionGrid?.addEventListener('click', async (event) => {
                const button = event.target.closest('[data-child-panel-action]');
                if (!button || !activeChildCard) {
                    return;
                }

                event.preventDefault();
                const action = button.dataset.childPanelAction || 'more';
                const childId = activeChildCard.dataset.childId || '';
                if (action === 'more') {
                    activeChildCard.querySelector('[data-child-quick-action="more"]')?.click();
                    return;
                }

                await openConfiguredChildAction(action, childId);
            });

            childrenOverviewCard?.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.target.closest('[data-child-quick-action]')) {
                    return;
                }

                const card = event.target.closest('.nf-child-card');
                if (card) {
                    openChildPanel(card);
                }
            });

            childrenOverviewCard?.addEventListener('keydown', (event) => {
                if (!['Enter', ' '].includes(event.key) || event.target.closest('[data-child-quick-action]')) {
                    return;
                }

                const card = event.target.closest('.nf-child-card');
                if (!card) {
                    return;
                }

                event.preventDefault();
                openChildPanel(card);
            });
        });


        // =============================================
        // SIGN OUT MODAL FIX -  tays open until processing completes
        // =============================================

        (function() {
            let signOutInProgress = false;

            const signOutModal = document.getElementById('signOutModal');
            const signOutForm = signOutModal ? signOutModal.querySelector('form') : null;

            if (signOutForm) {
                signOutForm.addEventListener('submit', function(e) {
                    if (signOutInProgress) {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }

                    signOutInProgress = true;

                    // Disable submit button
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Processing...';
                    }

                    // Disable cancel button also
                    const cancelBtn = signOutModal.querySelector('[data-bs-dismiss="modal"]');
                    if (cancelBtn) {
                        cancelBtn.disabled = true;
                    }

                    // CRITICAL: DO NOT close modal here - let it stay open during processing
                    // Modal will close naturally when page redirects or after response

                    // Set a timeout to reset if something goes wrong (30 seconds)
                    setTimeout(() => {
                        signOutInProgress = false;
                        if (submitBtn && document.body.contains(submitBtn)) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Sign Out';
                        }
                        if (cancelBtn && document.body.contains(cancelBtn)) {
                            cancelBtn.disabled = false;
                        }
                    }, 30000);

                    // Let form submit naturally - page will redirect after processing
                    return true;
                });
            }

            // Fix for ALL other forms - prevent double submission
            const submittingForms = new Set();
            const allForms = document.querySelectorAll('form:not(#signOutModal form)');

            allForms.forEach((form) => {
                if (form.method === 'GET') return;

                form.addEventListener('submit', function(e) {
                    if (submittingForms.has(this)) {
                        e.preventDefault();
                        e.stopPropagation();
                        return;
                    }

                    submittingForms.add(this);

                    const submitBtn = this.querySelector('button[type="submit"]');
                    let originalText = '';
                    if (submitBtn && !submitBtn.disabled) {
                        originalText = submitBtn.textContent;
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Processing...';
                    }

                    setTimeout(() => {
                        submittingForms.delete(this);
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = originalText;
                        }
                    }, 3000);
                });
            });

            // Fix Sign Note - show proper names
            const fixSignNote = () => {
                const signNotes = document.querySelectorAll('[data-sign-note]');
                signNotes.forEach((noteInput) => {
                    const form = noteInput.closest('form');
                    if (!form) return;

                    const updateNote = () => {
                        const selectedChildren = form.querySelectorAll(
                            'input[name="sign_children[]"]:checked');
                        const signType = form.querySelector('input[name="sign_type"]')?.value ||
                            form.dataset.signKind || 'sign_in';
                        const signLabel = signType === 'sign_out' ? 'Sign Out' : 'Sign In';

                        if (selectedChildren.length === 0) {
                            noteInput.value = `No child selected: ${signLabel}`;
                        } else if (selectedChildren.length === 1) {
                            const childName = selectedChildren[0].closest('.message-child')
                                ?.querySelector('.message-child-name')?.textContent?.trim() || 'Child';
                            noteInput.value = `${childName}: ${signLabel}`;
                        } else {
                            const names = Array.from(selectedChildren).map(child =>
                                child.closest('.message-child')
                                ?.querySelector('.message-child-name')?.textContent?.trim() ||
                                'Child'
                            ).join(', ');
                            const displayNames = names.length > 60 ? names.substring(0, 57) + '...' :
                                names;
                            noteInput.value = `${displayNames}: ${signLabel}`;
                        }
                    };

                    updateNote();

                    form.querySelectorAll('input[name="sign_children[]"]').forEach((cb) => {
                        cb.addEventListener('change', updateNote);
                    });
                });
            };

            // Run fixes
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', fixSignNote);
            } else {
                fixSignNote();
            }
        })();

     
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const calendarData = document.querySelector('[data-dashboard-calendar-events]');
            const calendarModalElement = document.getElementById('dashboardCalendarEventModal');
            const calendarModalBody = calendarModalElement?.querySelector('[data-dashboard-calendar-modal-body]');
            const calendarModalDate = calendarModalElement?.querySelector('[data-dashboard-calendar-modal-date]');
            const calendarDays = document.querySelectorAll('[data-calendar-date]');
            const monthControl = document.querySelector('.nf-dashboard-calendar-month-control');
            const monthTrigger = monthControl?.querySelector('[data-dashboard-calendar-month-trigger]');
            const monthInput = monthControl?.querySelector('[data-dashboard-calendar-month-input]');

            if (monthTrigger && monthInput) {
                monthTrigger.addEventListener('click', (event) => {
                    event.stopPropagation();
                    try {
                        if (monthInput.showPicker) {
                            monthInput.showPicker();
                            return;
                        }
                    } catch (error) {
                        // Fall through to the native input click on browsers that restrict showPicker().
                    }
                    monthInput.focus();
                    monthInput.click();
                });

                monthInput.addEventListener('change', () => {
                    if (!monthInput.value) {
                        return;
                    }

                    const targetUrl = new URL(window.location.href);
                    targetUrl.searchParams.set('date', `${monthInput.value}-01`);
                    targetUrl.searchParams.delete('page');
                    window.location.assign(targetUrl.toString());
                });
            }

            if (!calendarData || !calendarModalElement || !calendarModalBody || !calendarDays.length) {
                return;
            }

            let events = [];
            try {
                events = JSON.parse(calendarData.textContent || '[]');
            } catch (error) {
                events = [];
            }

            const eventsByDate = events.reduce((groups, item) => {
                const date = item.date || '';
                if (!groups[date]) {
                    groups[date] = [];
                }
                groups[date].push(item);
                return groups;
            }, {});

            const escapeText = (value) => String(value ?? '');
            const priorityClass = (value) => String(value || '').toLowerCase() === 'high' ? 'high' :
                (String(value || '').toLowerCase() === 'medium' ? 'medium' : 'low');

            const renderEvents = (date) => {
                const dateEvents = eventsByDate[date] || [];
                calendarModalBody.innerHTML = '';
                if (!dateEvents.length) {
                    calendarModalBody.textContent = 'No tasks or reminders for this date.';
                    return;
                }

                dateEvents.forEach((item) => {
                    const wrapper = document.createElement('article');
                    wrapper.className = 'nf-calendar-event-item';

                    const heading = document.createElement('div');
                    heading.className = 'nf-calendar-event-heading';
                    const title = document.createElement('div');
                    title.className = 'nf-calendar-event-title';
                    title.textContent = escapeText(item.title);
                    const priority = document.createElement('span');
                    priority.className = `nf-calendar-event-priority is-${priorityClass(item.priority)}`;
                    priority.textContent = escapeText(item.priority);
                    heading.append(title, priority);

                    const meta = document.createElement('div');
                    meta.className = 'nf-calendar-event-meta';
                    meta.textContent = `${escapeText(item.date_label)} · ${escapeText(item.category)} · ${escapeText(item.source)}`;

                    const description = document.createElement('p');
                    description.className = 'nf-calendar-event-description';
                    description.textContent = escapeText(item.description);

                    wrapper.append(heading, meta, description);
                    if (item.url) {
                        const link = document.createElement('a');
                        link.className = 'nf-calendar-event-link';
                        link.href = item.url;
                        link.textContent = 'Open task details →';
                        wrapper.appendChild(link);
                    }
                    calendarModalBody.appendChild(wrapper);
                });
            };

            const showCalendarModal = (date) => {
                renderEvents(date);
                if (calendarModalDate) {
                    calendarModalDate.textContent = eventsByDate[date]?.[0]?.date_label || date;
                }
                if (window.bootstrap?.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(calendarModalElement).show();
                } else {
                    calendarModalElement.classList.add('show');
                    calendarModalElement.style.display = 'block';
                }
            };

            calendarDays.forEach((day) => {
                day.addEventListener('click', () => showCalendarModal(day.dataset.calendarDate || ''));
            });
        });
    </script>
    <script>
        // "+ New" menu in the top bar: /home?log=diaper|sleep|solid opens that log form.
        window.addEventListener('load', () => {
            const url = new URL(window.location.href);
            const log = url.searchParams.get('log');
            const trigger = { diaper: '[data-diaper-trigger]', sleep: '[data-sleep-trigger]', solid: '[data-solid-trigger]' }[log];
            if (!trigger) return;
            url.searchParams.delete('log');
            window.history.replaceState({}, '', url.toString());
            document.querySelector(trigger)?.click();
        });
    </script>
    <script>
        // Quick action groups (section 5): a group button opens its first form; a row of type
        // buttons at the top of the form switches to the group's other forms.
        (() => {
            let pending = null;   // {types, index} for the form about to open
            let switchTo = null;  // {types, index} to open once the current form has closed

            const openType = (types, index) => {
                const trigger = document.querySelector(`[${types[index].trigger}]`);
                if (!trigger) return;
                pending = { types, index };
                trigger.click();
                // Forms that open without a Bootstrap modal never consume `pending`.
                window.setTimeout(() => { pending = null; }, 1500);
            };

            document.addEventListener('click', (event) => {
                const groupButton = event.target.closest('[data-qa-group]');
                if (groupButton) {
                    event.preventDefault();
                    let types = [];
                    try { types = JSON.parse(groupButton.dataset.qaTypes || '[]'); } catch (e) { types = []; }
                    if (types.length) openType(types, 0);
                    return;
                }
                const typeButton = event.target.closest('[data-qa-type-index]');
                if (typeButton) {
                    const picker = typeButton.closest('[data-qa-type-picker]');
                    const modalEl = typeButton.closest('.modal');
                    const types = JSON.parse(picker.dataset.types);
                    const index = Number(typeButton.dataset.qaTypeIndex);
                    if (types[index].trigger === picker.dataset.current) return;
                    switchTo = { types, index };
                    window.bootstrap?.Modal.getInstance(modalEl)?.hide();
                }
            });

            document.addEventListener('show.bs.modal', (event) => {
                const modalEl = event.target;
                modalEl.querySelector('[data-qa-type-picker]')?.remove();
                if (!pending) return;
                const { types, index } = pending;
                pending = null;
                if (types.length < 2) return;
                const body = modalEl.querySelector('.modal-body') || modalEl.querySelector('.modal-content');
                if (!body) return;
                const picker = document.createElement('div');
                picker.className = 'qa-type-picker';
                picker.setAttribute('data-qa-type-picker', '');
                picker.setAttribute('role', 'group');
                picker.setAttribute('aria-label', 'Choose a type');
                picker.dataset.types = JSON.stringify(types);
                picker.dataset.current = types[index].trigger;
                types.forEach((type, i) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = `btn btn-sm ${i === index ? 'btn-primary' : 'btn-outline-primary'}`;
                    button.dataset.qaTypeIndex = String(i);
                    button.setAttribute('aria-pressed', i === index ? 'true' : 'false');
                    button.textContent = type.label;
                    picker.appendChild(button);
                });
                body.prepend(picker);
            });

            document.addEventListener('hidden.bs.modal', () => {
                if (!switchTo) return;
                const { types, index } = switchTo;
                switchTo = null;
                openType(types, index);
            });
        })();
    </script>
    <script>
        // Section 5: "Mark remaining children absent" sends the children still shown as absent (not yet marked).
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('[data-mark-absent-form]');
            if (!form) return;
            const remaining = () => Array.from(document.querySelectorAll('.nf-child-card[data-child-status="absent"]:not([data-child-absence-marked])'));
            document.getElementById('markAbsentModal')?.addEventListener('show.bs.modal', () => {
                const cards = remaining();
                const summary = form.querySelector('[data-mark-absent-summary]');
                if (summary) {
                    summary.textContent = cards.length
                        ? `${cards.length} ${cards.length === 1 ? 'child has' : 'children have'} not signed in: ${cards.map((card) => card.dataset.childName).join(', ')}.`
                        : 'Every child is signed in or already marked absent.';
                }
                form.querySelector('button[type="submit"]').disabled = cards.length === 0;
            });
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const body = new FormData(form);
                remaining().forEach((card) => body.append('child_ids[]', card.dataset.childId));
                const error = form.querySelector('[data-mark-absent-error]');
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                        body,
                    });
                    if (!response.ok) throw new Error('failed');
                    window.location.reload();
                } catch (e) {
                    if (error) {
                        error.textContent = 'Could not save. Please try again.';
                        error.classList.remove('d-none');
                    }
                }
            });
        });
    </script>
