document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const confirmation = form.dataset.confirm;
    if (confirmation && !window.confirm(confirmation)) {
        event.preventDefault();
    }
});

const sidebarToggle = document.querySelector('[data-sidebar-toggle="mobile"]');
if (sidebarToggle instanceof HTMLButtonElement) {
    const sidebar = sidebarToggle.closest('.sidebar');
    const navigation = sidebar?.querySelector('.primary-nav');
    if (sidebar instanceof HTMLElement && navigation instanceof HTMLElement) {
        const closeNavigation = (restoreFocus = false) => {
            sidebar.classList.remove('is-open');
            sidebarToggle.setAttribute('aria-expanded', 'false');
            sidebarToggle.setAttribute('aria-label', 'Open navigation');
            if (restoreFocus) {
                sidebarToggle.focus();
            }
        };

        sidebarToggle.addEventListener('click', () => {
            const isOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
            sidebar.classList.toggle('is-open', !isOpen);
            sidebarToggle.setAttribute('aria-expanded', String(!isOpen));
            sidebarToggle.setAttribute('aria-label', isOpen ? 'Open navigation' : 'Close navigation');
        });

        navigation.addEventListener('click', () => closeNavigation());
        document.addEventListener('click', (event) => {
            if (
                sidebarToggle.getAttribute('aria-expanded') === 'true'
                && event.target instanceof Node
                && !sidebar.contains(event.target)
            ) {
                closeNavigation();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebarToggle.getAttribute('aria-expanded') === 'true') {
                closeNavigation(true);
            }
        });
    }
}

const desktopSidebarToggle = document.querySelector('[data-sidebar-toggle="desktop"]');
if (desktopSidebarToggle instanceof HTMLButtonElement) {
    const appShell = desktopSidebarToggle.closest('.app-shell');
    const sidebar = appShell?.querySelector('.sidebar');
    const mobileSidebarToggle = document.querySelector('[data-sidebar-toggle="mobile"]');
    if (appShell instanceof HTMLElement && sidebar instanceof HTMLElement) {
        const setSidebarCollapsed = (collapsed) => {
            appShell.classList.toggle('sidebar-collapsed', collapsed);
            sidebar.inert = collapsed;
            desktopSidebarToggle.setAttribute('aria-expanded', String(!collapsed));
            desktopSidebarToggle.setAttribute('aria-label', collapsed ? 'Open sidebar' : 'Collapse sidebar');
        };

        desktopSidebarToggle.addEventListener('click', () => {
            setSidebarCollapsed(!appShell.classList.contains('sidebar-collapsed'));
        });

        window.matchMedia('(min-width: 761px)').addEventListener('change', (event) => {
            sidebar.classList.remove('is-open');
            if (mobileSidebarToggle instanceof HTMLButtonElement) {
                mobileSidebarToggle.setAttribute('aria-expanded', 'false');
                mobileSidebarToggle.setAttribute('aria-label', 'Open navigation');
            }
            if (!event.matches) {
                setSidebarCollapsed(false);
            }
        });
    }
}

const timezoneForm = document.querySelector('[data-timezone-sync]');
if (timezoneForm instanceof HTMLFormElement) {
    const timezoneInput = timezoneForm.querySelector('input[name="timezone"]');
    if (timezoneInput instanceof HTMLInputElement) {
        const browserTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (browserTimezone && browserTimezone !== timezoneInput.value) {
            timezoneInput.value = browserTimezone;
            fetch(timezoneForm.getAttribute('action'), {
                method: 'POST',
                body: new FormData(timezoneForm),
                headers: { Accept: 'application/json' },
            })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error(`LifeOS could not save the browser time zone (HTTP ${response.status}).`);
                    }
                    return response.json();
                })
                .then((result) => {
                    if (result.updated) {
                        window.location.reload();
                    }
                })
                .catch((error) => {
                    const notice = document.createElement('p');
                    notice.className = 'notice notice-error';
                    notice.setAttribute('role', 'alert');
                    notice.textContent = error.message;
                    document.querySelector('.calendar-heading')?.prepend(notice);
                });
        }
    }
}

const allDayToggle = document.querySelector('[data-all-day-toggle]');
if (allDayToggle instanceof HTMLInputElement) {
    const timedFields = document.querySelector('[data-timed-fields]');
    const allDayFields = document.querySelector('[data-all-day-fields]');

    const updateEventFields = () => {
        if (!(timedFields instanceof HTMLElement) || !(allDayFields instanceof HTMLElement)) {
            return;
        }

        const isAllDay = allDayToggle.checked;
        timedFields.hidden = isAllDay;
        allDayFields.hidden = !isAllDay;
        timedFields.querySelectorAll('input').forEach((input) => {
            input.disabled = isAllDay;
        });
        allDayFields.querySelectorAll('input').forEach((input) => {
            input.disabled = !isAllDay;
        });
    };

    allDayToggle.addEventListener('change', updateEventFields);
    updateEventFields();
}

const financeType = document.querySelector('[data-finance-type]');
const financeCategory = document.querySelector('[data-finance-category]');
if (financeType instanceof HTMLSelectElement && financeCategory instanceof HTMLSelectElement) {
    const updateFinanceCategories = () => {
        financeCategory.querySelectorAll('optgroup[data-finance-category-group]').forEach((group) => {
            if (!(group instanceof HTMLOptGroupElement)) {
                return;
            }
            group.disabled = group.dataset.financeCategoryGroup !== financeType.value;
        });

        const selectedOption = financeCategory.selectedOptions[0];
        if (selectedOption?.parentElement instanceof HTMLOptGroupElement && selectedOption.parentElement.disabled) {
            const firstAvailableOption = financeCategory.querySelector(
                `optgroup[data-finance-category-group="${financeType.value}"] option`
            );
            if (firstAvailableOption instanceof HTMLOptionElement) {
                financeCategory.selectedIndex = Array.from(financeCategory.options).indexOf(firstAvailableOption);
            }
        }
    };

    financeType.addEventListener('change', updateFinanceCategories);
    updateFinanceCategories();
}

const currencyConverter = document.querySelector('[data-currency-converter]');
if (currencyConverter instanceof HTMLElement) {
    const converterForm = currencyConverter.querySelector('[data-converter-form]');
    const amountInput = currencyConverter.querySelector('[data-converter-amount]');
    const fromSelect = currencyConverter.querySelector('[data-converter-from]');
    const toSelect = currencyConverter.querySelector('[data-converter-to]');
    const result = currencyConverter.querySelector('[data-converter-result]');
    const submitButton = currencyConverter.querySelector('[data-converter-submit]');

    if (
        converterForm instanceof HTMLFormElement
        && amountInput instanceof HTMLInputElement
        && fromSelect instanceof HTMLSelectElement
        && toSelect instanceof HTMLSelectElement
        && result instanceof HTMLParagraphElement
        && submitButton instanceof HTMLButtonElement
    ) {
        converterForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            result.hidden = false;
            result.classList.remove('is-error');
            result.textContent = 'Getting the latest available reference rate…';
            submitButton.disabled = true;

            try {
                const amount = Number(amountInput.value);
                const from = fromSelect.value;
                const to = toSelect.value;
                if (!Number.isFinite(amount) || amount <= 0) {
                    throw new Error('Enter an amount greater than zero.');
                }

                let convertedAmount = amount;
                let rateDate = '';
                if (from !== to) {
                    const url = new URL('https://api.frankfurter.dev/v2/rates');
                    url.searchParams.set('base', from);
                    url.searchParams.set('quotes', to);
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`Exchange-rate service returned HTTP ${response.status}. Please try again later.`);
                    }

                    const rates = await response.json();
                    const quote = Array.isArray(rates)
                        ? rates.find((entry) => entry.base === from && entry.quote === to)
                        : null;
                    if (
                        !quote
                        || typeof quote.rate !== 'number'
                        || !Number.isFinite(quote.rate)
                        || quote.rate <= 0
                        || typeof quote.date !== 'string'
                    ) {
                        throw new Error('A reference rate is not available for this currency pair right now.');
                    }

                    convertedAmount *= quote.rate;
                    rateDate = ` Reference rate: 1 ${from} = ${quote.rate} ${to} (${quote.date}).`;
                }

                const formattedAmount = new Intl.NumberFormat(undefined, {
                    style: 'currency',
                    currency: to,
                }).format(convertedAmount);
                result.textContent = `${formattedAmount}${rateDate}`;
            } catch (error) {
                result.classList.add('is-error');
                result.textContent = error instanceof Error
                    ? `${error.message} Check your internet connection and try again.`
                    : 'Currency conversion failed. Check your internet connection and try again.';
            } finally {
                submitButton.disabled = false;
            }
        });
    }
}

const manifestLink = document.querySelector('link[rel="manifest"]');
if (
    'serviceWorker' in navigator
    && manifestLink instanceof HTMLLinkElement
    && window.isSecureContext
) {
    const serviceWorkerUrl = new URL('service-worker.js', manifestLink.href);
    const serviceWorkerScope = new URL('./', serviceWorkerUrl);
    navigator.serviceWorker.register(serviceWorkerUrl.href, { scope: serviceWorkerScope.pathname })
        .then(() => {
            const status = document.querySelector('[data-pwa-status]');
            if (status instanceof HTMLElement && status.textContent?.startsWith('Use your browser')) {
                status.textContent = 'LifeOS is ready to install when your browser offers the option.';
            }
        })
        .catch((error) => {
            console.error('LifeOS could not register offline support.', error);
            const status = document.querySelector('[data-pwa-status]');
            if (status instanceof HTMLElement) {
                status.textContent = 'Offline support could not be started. You can still use LifeOS online.';
            }
        });
}

const remindersButton = document.querySelector('[data-reminders-enable]');
const remindersStatus = document.querySelector('[data-reminders-status]');
const remindersEnabledKey = 'lifeosBrowserRemindersEnabled';
const notifiedRemindersKey = 'lifeosNotifiedReminders';
let remindersEnabled = false;
let remindersStorageAvailable = true;

const setReminderStatus = (message) => {
    if (remindersStatus instanceof HTMLElement) {
        remindersStatus.textContent = message;
    }
};

const updateReminderControl = () => {
    if (remindersButton instanceof HTMLButtonElement) {
        remindersButton.textContent = remindersEnabled
            ? 'Disable browser reminders'
            : 'Enable browser reminders';
    }
    if (!remindersStorageAvailable) {
        setReminderStatus('Browser storage is unavailable, so reminders cannot be saved on this device.');
        return;
    }
    if (remindersEnabled) {
        setReminderStatus(
            'Notification permission is ' + (
                'Notification' in window ? Notification.permission : 'unsupported'
            ) + '. Reminders run only while LifeOS is open.'
        );
    } else {
        setReminderStatus('Reminders are off on this browser.');
    }
};

try {
    remindersEnabled = window.localStorage.getItem(remindersEnabledKey) === 'true';
} catch (error) {
    remindersStorageAvailable = false;
    console.error('LifeOS could not read the browser reminder setting.', error);
}
updateReminderControl();

const pollLifeOSReminders = async () => {
    if (!remindersEnabled || !('Notification' in window) || Notification.permission !== 'granted') {
        return;
    }

    try {
        const apiUrl = new URL('api/reminders', manifestLink instanceof HTMLLinkElement
            ? manifestLink.href
            : window.location.href);
        const response = await fetch(apiUrl, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            throw new Error(`LifeOS could not check reminders (HTTP ${response.status}).`);
        }

        const payload = await response.json();
        if (!Array.isArray(payload.items)) {
            throw new Error('LifeOS returned an invalid reminder response.');
        }

        const seen = JSON.parse(window.localStorage.getItem(notifiedRemindersKey) || '{}');
        if (seen === null || typeof seen !== 'object' || Array.isArray(seen)) {
            throw new Error('The saved browser reminder history is invalid.');
        }

        for (const reminder of payload.items) {
            if (
                !reminder
                || typeof reminder.id !== 'string'
                || typeof reminder.title !== 'string'
                || typeof reminder.body !== 'string'
                || Object.prototype.hasOwnProperty.call(seen, reminder.id)
            ) {
                continue;
            }

            seen[reminder.id] = Date.now();
            const retained = Object.fromEntries(
                Object.entries(seen)
                    .sort((left, right) => left[1] - right[1])
                    .slice(-100)
            );
            window.localStorage.setItem(notifiedRemindersKey, JSON.stringify(retained));

            try {
                if ('serviceWorker' in navigator) {
                    const registration = await navigator.serviceWorker.ready;
                    if (typeof registration.showNotification === 'function') {
                        await registration.showNotification(reminder.title, {
                            body: reminder.body,
                            tag: reminder.id,
                        });
                        continue;
                    }
                }
                new Notification(reminder.title, { body: reminder.body, tag: reminder.id });
            } catch (error) {
                delete seen[reminder.id];
                window.localStorage.setItem(notifiedRemindersKey, JSON.stringify(seen));
                throw error;
            }
        }
    } catch (error) {
        setReminderStatus(error instanceof Error
            ? error.message
            : 'LifeOS could not check browser reminders.');
        console.error('LifeOS reminder check failed.', error);
    }
};

if (remindersButton instanceof HTMLButtonElement) {
    remindersButton.addEventListener('click', async () => {
        if (remindersEnabled) {
            try {
                window.localStorage.setItem(remindersEnabledKey, 'false');
            } catch (error) {
                setReminderStatus('Browser storage is unavailable, so reminders could not be disabled.');
                console.error('LifeOS could not update the browser reminder setting.', error);
                return;
            }
            remindersEnabled = false;
            updateReminderControl();
            return;
        }

        if (!('Notification' in window)) {
            setReminderStatus('This browser does not support notifications.');
            return;
        }

        try {
            const permission = await Notification.requestPermission();
            if (permission !== 'granted') {
                setReminderStatus(permission === 'denied'
                    ? 'Notifications are blocked for this site. Allow them in your browser settings to enable reminders.'
                    : 'Notification permission was not granted.');
                return;
            }
            window.localStorage.setItem(remindersEnabledKey, 'true');
            remindersEnabled = true;
            updateReminderControl();
            await pollLifeOSReminders();
        } catch (error) {
            setReminderStatus(error instanceof Error
                ? error.message
                : 'LifeOS could not enable browser reminders.');
            console.error('LifeOS could not enable browser reminders.', error);
        }
    });
}

if (remindersEnabled && 'Notification' in window && Notification.permission === 'granted') {
    pollLifeOSReminders();
    window.setInterval(pollLifeOSReminders, 60_000);
}

let deferredInstallPrompt = null;
const installButton = document.querySelector('[data-pwa-install]');
if (installButton instanceof HTMLButtonElement) {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        installButton.hidden = false;
    });

    installButton.addEventListener('click', async () => {
        if (!deferredInstallPrompt) {
            return;
        }
        deferredInstallPrompt.prompt();
        await deferredInstallPrompt.userChoice;
        deferredInstallPrompt = null;
        installButton.hidden = true;
    });

    window.addEventListener('appinstalled', () => {
        installButton.hidden = true;
        const status = document.querySelector('[data-pwa-status]');
        if (status instanceof HTMLElement) {
            status.textContent = 'LifeOS has been installed on this device.';
        }
    });
}
