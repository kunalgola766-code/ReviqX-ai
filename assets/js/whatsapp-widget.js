/**
 * whatsapp-widget.js
 * Feature 5: Global WhatsApp Support Button
 * Renders a floating WhatsApp button configured via window.WA_CONFIG
 */
(function () {
    var config = window.WA_CONFIG || {
        number: '',
        message: 'Hi! I need help with Reviqx AI.',
        enabled: false
    };

    if (!config.enabled || !config.number) return;

    var url = 'https://wa.me/' + config.number.replace(/\D/g, '') + '?text=' + encodeURIComponent(config.message || 'Hi!');

    // Inject styles
    var style = document.createElement('style');
    style.textContent = [
        '.wa-float-btn {',
        '    position: fixed;',
        '    bottom: 28px;',
        '    right: 28px;',
        '    width: 60px;',
        '    height: 60px;',
        '    background: linear-gradient(145deg, #2ECC71 0%, #25D366 50%, #128C7E 100%);',
        '    border-radius: 50%;',
        '    display: flex;',
        '    align-items: center;',
        '    justify-content: center;',
        '    box-shadow: 0 4px 16px rgba(37,211,102,0.4), 0 2px 6px rgba(0,0,0,0.15);',
        '    z-index: 9999;',
        '    cursor: pointer;',
        '    text-decoration: none;',
        '    will-change: transform;',
        '    transform: translate3d(0, 0, 0);',
        '    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;',
        '    animation: wa-breathe 3s ease-in-out infinite;',
        '}',
        '.wa-float-btn:hover {',
        '    transform: scale(1.12) translateY(-4px);',
        '    box-shadow: 0 12px 32px rgba(37,211,102,0.5), 0 4px 10px rgba(0,0,0,0.2);',
        '    animation: none;',
        '}',
        '.wa-float-btn:active {',
        '    transform: scale(0.96);',
        '    box-shadow: 0 2px 8px rgba(37,211,102,0.3);',
        '}',
        '.wa-float-btn svg {',
        '    width: 30px;',
        '    height: 30px;',
        '    display: block;',
        '    transition: transform 0.25s ease;',
        '    filter: drop-shadow(0 1px 2px rgba(0,0,0,0.15));',
        '}',
        '.wa-float-btn:hover svg { transform: scale(1.08); }',

        /* Tooltip */
        '.wa-float-tooltip {',
        '    position: fixed;',
        '    bottom: 98px;',
        '    right: 28px;',
        '    background: #111827;',
        '    color: #F9FAFB;',
        '    font-size: 12px;',
        '    font-weight: 600;',
        '    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;',
        '    letter-spacing: 0.3px;',
        '    padding: 7px 14px;',
        '    border-radius: 999px;',
        '    white-space: nowrap;',
        '    z-index: 9998;',
        '    opacity: 0;',
        '    pointer-events: none;',
        '    transform: translateY(6px);',
        '    transition: opacity 0.2s ease, transform 0.2s ease;',
        '    box-shadow: 0 4px 12px rgba(0,0,0,0.2);',
        '}',
        '.wa-float-tooltip::after {',
        '    content: "";',
        '    position: absolute;',
        '    bottom: -5px;',
        '    right: 22px;',
        '    width: 10px;',
        '    height: 10px;',
        '    background: #111827;',
        '    transform: rotate(45deg);',
        '    border-radius: 2px;',
        '}',
        '.wa-float-btn:hover + .wa-float-tooltip {',
        '    opacity: 1;',
        '    transform: translateY(0);',
        '}',

        /* Pulse ring */
        '.wa-float-btn::before {',
        '    content: "";',
        '    position: absolute;',
        '    inset: -4px;',
        '    border-radius: 50%;',
        '    border: 2px solid rgba(37,211,102,0.45);',
        '    opacity: 0;',
        '    animation: wa-ring 3s ease-in-out infinite;',
        '}',
        '@media (max-width: 768px) {',
        '    .wa-float-btn {',
        '        bottom: 76px !important;',
        '        right: 16px !important;',
        '        width: 50px !important;',
        '        height: 50px !important;',
        '    }',
        '    .wa-float-btn svg {',
        '        width: 25px !important;',
        '        height: 25px !important;',
        '    }',
        '    .wa-float-tooltip {',
        '        bottom: 134px !important;',
        '        right: 16px !important;',
        '    }',
        '}',
        '@keyframes wa-breathe {',
        '    0%, 100% { box-shadow: 0 4px 16px rgba(37,211,102,0.4), 0 2px 6px rgba(0,0,0,0.15); }',
        '    50%  { box-shadow: 0 4px 24px rgba(37,211,102,0.65), 0 2px 6px rgba(0,0,0,0.15); }',
        '}',
        '@keyframes wa-ring {',
        '    0%   { transform: scale(1);   opacity: 0.7; }',
        '    80%  { transform: scale(1.5); opacity: 0; }',
        '    100% { transform: scale(1.5); opacity: 0; }',
        '}',
    ].join('\n');
    document.head.appendChild(style);

    // Create button with clean official WhatsApp SVG icon
    var btn = document.createElement('a');
    btn.href = url;
    btn.target = '_blank';
    btn.rel = 'noopener noreferrer';
    btn.className = 'wa-float-btn';
    btn.setAttribute('aria-label', 'Chat on WhatsApp');
    btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="white"><path d="M16 0C7.163 0 0 7.163 0 16c0 2.822.736 5.472 2.027 7.773L0 32l8.437-2.01A15.93 15.93 0 0 0 16 32c8.837 0 16-7.163 16-16S24.837 0 16 0zm0 29.333a13.27 13.27 0 0 1-6.761-1.845l-.485-.287-5.01 1.194 1.234-4.874-.317-.5A13.239 13.239 0 0 1 2.667 16C2.667 8.636 8.636 2.667 16 2.667S29.333 8.636 29.333 16 23.364 29.333 16 29.333zm7.273-9.87c-.398-.199-2.354-1.161-2.719-1.294-.365-.133-.631-.199-.897.199-.266.398-1.029 1.294-1.262 1.56-.232.266-.465.299-.863.1-.398-.2-1.681-.619-3.203-1.977-1.184-1.057-1.983-2.363-2.215-2.761-.232-.398-.025-.613.174-.811.179-.178.398-.465.597-.698.199-.232.266-.398.398-.664.133-.266.066-.498-.033-.698-.1-.199-.897-2.162-1.229-2.96-.323-.777-.651-.672-.897-.684l-.764-.013c-.266 0-.698.1-1.063.498-.365.398-1.395 1.362-1.395 3.325s1.428 3.856 1.627 4.122c.199.266 2.811 4.29 6.812 6.017.952.411 1.695.657 2.274.841.955.304 1.825.261 2.513.158.767-.114 2.354-.962 2.686-1.891.332-.93.332-1.727.232-1.892-.1-.165-.365-.265-.763-.464z"/></svg>';

    // Tooltip
    var tooltip = document.createElement('div');
    tooltip.className = 'wa-float-tooltip';
    tooltip.textContent = '💬 Chat Support';

    document.body.appendChild(btn);
    document.body.appendChild(tooltip);
})();