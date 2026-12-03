(function () {
    'use strict';

    if (!window.fetch || !window.FormData) {
        return;
    }

    function setStatus(bar, message, isError) {
        var status = bar.querySelector('.siqo-table-session-status');
        if (!status) {
            return;
        }
        status.textContent = message || '';
        status.classList.toggle('is-error', !!isError);
    }

    function syncCloseAll(bar) {
        var closeAll = bar.querySelector('[data-table-close-all]');
        if (closeAll) {
            closeAll.disabled = !bar.querySelector('.siqo-table-chip.is-active');
        }
    }

    /*
     * Tiene allineate le card dei tavoli (e il footer del pannello ordine)
     * quando l'apertura viene cambiata dalla barra.
     */
    function syncCards(tableId, isActive) {
        if (!tableId) {
            return;
        }

        Array.prototype.forEach.call(document.querySelectorAll('.fo_table_cell[fo_tableid="' + tableId + '"]'), function (card) {
            card.setAttribute('data-session-active', isActive ? '1' : '0');
            var badge = card.querySelector('.fo_session_state');
            if (badge) {
                badge.classList.toggle('is-open', isActive);
                badge.textContent = isActive
                    ? (card.getAttribute('data-session-open-label') || 'Aperto')
                    : (card.getAttribute('data-session-closed-label') || 'Chiuso');
            }
        });

        var footer = document.querySelector('.FO_flash_tab_footer');
        var footerButton = footer ? footer.querySelector('.fo_session_button') : null;
        var currentInput = document.querySelector('input[name="table_ID"]');
        if (!footerButton || !currentInput || String(currentInput.value) !== String(tableId)) {
            return;
        }

        footerButton.setAttribute('data-active', isActive ? '1' : '0');
        footerButton.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        footerButton.classList.toggle('is-open-session', isActive);
        var label = footerButton.querySelector('.fo_session_button_label');
        if (label) {
            label.textContent = isActive
                ? (footer.getAttribute('data-label-close') || 'CHIUDI')
                : (footer.getAttribute('data-label-open') || 'APRI');
        }
    }

    function request(bar, data) {
        var body = new FormData();

        Object.keys(data).forEach(function (key) {
            body.append(key, data[key]);
        });

        body.append('_siqo_nonce', bar.getAttribute('data-nonce') || '');

        return fetch(bar.getAttribute('data-ajax-url') || window.ajaxurl || '/wp-admin/admin-ajax.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: body
        }).then(function (response) {
            return response.json();
        }).then(function (json) {
            if (!json || !json.success) {
                throw new Error(json && json.data && json.data.message ? json.data.message : 'Errore di comunicazione.');
            }
            return json.data;
        });
    }

    function toggleTable(button) {
        var bar = button.closest('.siqo-table-session-bar');
        var chip = button.closest('.siqo-table-chip');
        if (!bar || !chip) {
            return;
        }

        var action = button.getAttribute('data-do') === 'close' ? 'close' : 'open';
        var labelOpen = bar.getAttribute('data-label-open') || 'Apri';
        var labelClose = bar.getAttribute('data-label-close') || 'Chiudi';

        button.disabled = true;
        setStatus(bar, action === 'close' ? 'Chiusura...' : 'Apertura...', false);

        request(bar, {
            action: action === 'close' ? 'siqo_table_close' : 'siqo_table_open',
            table_id: chip.getAttribute('data-table-id') || '',
            do: action
        }).then(function (data) {
            var isActive = !!data.active;
            var statusLabel = chip.querySelector('.siqo-table-chip-status');

            chip.classList.toggle('is-active', isActive);
            chip.setAttribute('data-expires', isActive ? (data.expires_at || '') : '');
            button.setAttribute('data-do', isActive ? 'close' : 'open');
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            button.classList.toggle('is-open', !isActive);
            button.classList.toggle('is-close', isActive);
            button.textContent = isActive ? labelClose : labelOpen;

            if (statusLabel) {
                statusLabel.textContent = isActive ? (data.label || 'Attivo') : 'Non attivo';
            }

            setStatus(bar, isActive ? 'Tavolo aperto.' : 'Tavolo chiuso.', false);
            syncCloseAll(bar);
            syncCards(chip.getAttribute('data-table-id') || '', isActive);
        }).catch(function (error) {
            setStatus(bar, error.message || 'Errore di comunicazione.', true);
        }).then(function () {
            button.disabled = false;
        });
    }

    /*
     * QR del tavolo: si apre una finestra grande, leggibile dal cliente
     * anche a distanza. Il PNG viene generato (e messo in cache) dal server.
     */
    function openQr(button) {
        var bar = button.closest('.siqo-table-session-bar');
        if (!bar) {
            return;
        }
        var modal = bar.querySelector('[data-qr-modal]');
        if (!modal) {
            return;
        }

        var tableId = button.getAttribute('data-table-qr') || '';
        var image = modal.querySelector('.siqo-qr-modal-img');
        var title = modal.querySelector('.siqo-qr-modal-title');
        var link = modal.querySelector('.siqo-qr-modal-url');

        button.disabled = true;
        setStatus(bar, 'Preparo il QR...', false);

        request(bar, {
            action: 'siqo_table_qr',
            table_id: tableId
        }).then(function (data) {
            if (image) {
                image.src = data.url;
                image.alt = 'QR ' + (data.table || '');
            }
            if (title) {
                title.textContent = data.table || '';
            }
            if (link) {
                link.textContent = data.link || '';
            }
            /*
             * Nome file leggibile: "QR-Tavolo-1.png" finisce nella cartella
             * Download e si riconosce subito, invece di table_101_480_ab12cd34.
             */
            var download = modal.querySelector('[data-qr-download]');
            if (download && data.url) {
                download.href = data.url;
                download.setAttribute('download', 'QR-' + String(data.table || tableId).replace(/[^\w\-]+/g, '-') + '.png');
            }
            modal.hidden = false;
            setStatus(bar, '', false);
        }).catch(function (error) {
            setStatus(bar, error.message || 'Errore di comunicazione.', true);
        }).then(function () {
            button.disabled = false;
        });
    }

    /*
     * Stampa del QR: si stampa solo l'immagine con il nome del tavolo, non
     * tutta la pagina del gestionale. La finestra di stampa e' isolata in un
     * iframe nascosto, cosi' il layout su schermo non viene toccato.
     */
    function printQr(modal) {
        var image = modal.querySelector('.siqo-qr-modal-img');
        var title = modal.querySelector('.siqo-qr-modal-title');
        var link = modal.querySelector('.siqo-qr-modal-url');
        if (!image || !image.src) {
            return;
        }

        var frame = document.getElementById('siqo-qr-print-frame');
        if (!frame) {
            frame = document.createElement('iframe');
            frame.id = 'siqo-qr-print-frame';
            frame.setAttribute('aria-hidden', 'true');
            frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none;';
            document.body.appendChild(frame);
        }

        var doc = frame.contentDocument || frame.contentWindow.document;
        var table = title ? title.textContent : '';
        var url = link ? link.textContent : '';

        doc.open();
        doc.write(
            '<!DOCTYPE html><html><head><meta charset="utf-8"><title>QR ' + table + '</title>' +
            '<style>' +
            '@page{margin:14mm}' +
            'body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;text-align:center;color:#241c17}' +
            'h1{font-size:26px;margin:0 0 4px;font-weight:800}' +
            'p{margin:0 0 16px;font-size:12px;color:#6f6258;word-break:break-all}' +
            'img{width:78mm;height:78mm;image-rendering:pixelated}' +
            '.hint{margin-top:16px;font-size:13px;color:#3d332c}' +
            '</style></head><body>' +
            '<h1>' + table.replace(/[<>&]/g, '') + '</h1>' +
            '<img src="' + image.src + '" alt="">' +
            '<p class="hint">Inquadra con la fotocamera per ordinare</p>' +
            '<p>' + url.replace(/[<>&]/g, '') + '</p>' +
            '</body></html>'
        );
        doc.close();

        var fire = function () {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } catch (e) {
                // Se il browser blocca la stampa programmatica si apre l'immagine.
                window.open(image.src, '_blank');
            }
        };

        if (doc.readyState === 'complete') {
            fire();
        } else {
            frame.onload = fire;
        }
    }

    function closeQr(modal) {
        if (!modal) {
            return;
        }
        modal.hidden = true;
        var image = modal.querySelector('.siqo-qr-modal-img');
        if (image) {
            image.src = '';
        }
    }

    function closeAllTables(button) {        var bar = button.closest('.siqo-table-session-bar');
        if (!bar || button.disabled) {
            return;
        }

        if (!bar.querySelector('.siqo-table-chip.is-active')) {
            setStatus(bar, 'Nessun tavolo attivo.', false);
            return;
        }

        if (!window.confirm(bar.getAttribute('data-confirm-close-all') || 'Chiudere tutti i tavoli attivi?')) {
            return;
        }

        var labelOpen = bar.getAttribute('data-label-open') || 'Apri';

        button.disabled = true;
        setStatus(bar, 'Chiusura...', false);

        request(bar, {
            action: 'siqo_tables_close_all',
            do: 'close_all'
        }).then(function (data) {
            Array.prototype.forEach.call(bar.querySelectorAll('.siqo-table-chip'), function (chip) {
                chip.classList.remove('is-active');
                chip.setAttribute('data-expires', '');
                syncCards(chip.getAttribute('data-table-id') || '', false);

                var toggle = chip.querySelector('.siqo-table-toggle');
                if (toggle) {
                    toggle.setAttribute('data-do', 'open');
                    toggle.setAttribute('aria-pressed', 'false');
                    toggle.classList.remove('is-close');
                    toggle.classList.add('is-open');
                    toggle.textContent = labelOpen;
                }

                var statusLabel = chip.querySelector('.siqo-table-chip-status');
                if (statusLabel) {
                    statusLabel.textContent = 'Non attivo';
                }
            });

            setStatus(bar, data.message || ((data.closed || 0) + ' tavoli chiusi.'), false);
        }).catch(function (error) {
            setStatus(bar, error.message || 'Errore di comunicazione.', true);
        }).then(function () {
            syncCloseAll(bar);
        });
    }

    document.addEventListener('click', function (event) {
        /*
         * Collasso della barra Tavoli/QR: lo stato reale si legge dal DOM
         * (hidden sul body), così non serve memoria e due istanze non si
         * pestano i piedi. La barra parte chiusa per non rubare mezza pagina
         * quando i tavoli sono tanti.
         */
        var sessionToggle = event.target.closest('[data-session-toggle]');
        if (sessionToggle) {
            var sessionBar = sessionToggle.closest('.siqo-table-session-bar');
            var sessionBody = sessionBar ? sessionBar.querySelector('[data-session-body]') : null;
            if (sessionBody) {
                var willOpen = sessionBody.hidden;
                sessionBody.hidden = !willOpen;
                sessionToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (sessionBar) {
                    sessionBar.setAttribute('data-collapsed', willOpen ? '0' : '1');
                }
            }
            return;
        }

        var qrClose = event.target.closest('[data-qr-close]');
        if (qrClose) {
            closeQr(qrClose.closest('[data-qr-modal]'));
            return;
        }

        var qrPrint = event.target.closest('[data-qr-print]');
        if (qrPrint) {
            printQr(qrPrint.closest('[data-qr-modal]'));
            return;
        }

        var qrButton = event.target.closest('[data-table-qr]');
        if (qrButton) {
            openQr(qrButton);
            return;
        }

        var closeAll = event.target.closest('[data-table-close-all]');
        if (closeAll) {
            closeAllTables(closeAll);
            return;
        }

        var toggle = event.target.closest('.siqo-table-toggle');
        if (toggle && toggle.closest('.siqo-table-session-bar')) {
            toggleTable(toggle);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        Array.prototype.forEach.call(document.querySelectorAll('[data-qr-modal]:not([hidden])'), function (modal) {
            closeQr(modal);
        });
    });
})();
