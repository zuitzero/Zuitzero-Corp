/**
 * Vantara 2.0 — Toast Notification System
 * Replaces all alert() calls with premium visual notifications
 */
const VantaraToast = {
    container: null,
    init() {
        if (this.container) return;
        this.container = document.createElement('div');
        this.container.id = 'toast-container';
        this.container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px;max-width:380px;width:100%;pointer-events:none;';
        document.body.appendChild(this.container);
    },
    show(message, type = 'success', duration = 4000) {
        this.init();
        const icons = { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' };
        const colors = {
            success: 'rgba(34,197,94,.15)', error: 'rgba(239,68,68,.15)',
            warning: 'rgba(245,158,11,.15)', info: 'rgba(59,130,246,.15)'
        };
        const borders = {
            success: 'rgba(34,197,94,.3)', error: 'rgba(239,68,68,.3)',
            warning: 'rgba(245,158,11,.3)', info: 'rgba(59,130,246,.3)'
        };
        const barColors = {
            success: '#22c55e', error: '#ef4444', warning: '#f59e0b', info: '#3b82f6'
        };
        const toast = document.createElement('div');
        toast.style.cssText = `
            background:${colors[type]};backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);
            border:1px solid ${borders[type]};border-radius:12px;padding:14px 18px;
            display:flex;align-items:center;gap:10px;pointer-events:auto;
            animation:slideInRight .3s ease-out;position:relative;overflow:hidden;
            box-shadow:0 10px 25px rgba(0,0,0,.3);cursor:pointer;
            font-family:'Inter',sans-serif;font-size:.875rem;color:#f1f5f9;
        `;
        toast.innerHTML = `<span style="font-size:1.1rem;flex-shrink:0;">${icons[type]}</span>
            <span style="flex:1;line-height:1.4;">${message}</span>
            <span style="opacity:.5;font-size:.8rem;cursor:pointer;" onclick="this.parentElement.remove()">✕</span>
            <div style="position:absolute;bottom:0;left:0;height:3px;background:${barColors[type]};width:100%;animation:shrink ${duration}ms linear forwards;border-radius:0 0 12px 12px;"></div>`;
        toast.onclick = () => toast.remove();
        this.container.appendChild(toast);
        setTimeout(() => {
            toast.style.animation = 'slideOutRight .3s ease-in forwards';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },
    success(msg) { this.show(msg, 'success'); },
    error(msg) { this.show(msg, 'error', 6000); },
    warning(msg) { this.show(msg, 'warning', 5000); },
    info(msg) { this.show(msg, 'info'); }
};

// Add animations
const toastStyle = document.createElement('style');
toastStyle.textContent = `
    @keyframes slideInRight{from{opacity:0;transform:translateX(40px)}to{opacity:1;transform:translateX(0)}}
    @keyframes slideOutRight{from{opacity:1;transform:translateX(0)}to{opacity:0;transform:translateX(40px)}}
    @keyframes shrink{from{width:100%}to{width:0%}}
`;
document.head.appendChild(toastStyle);

// Global helper - use toast() anywhere
function toast(msg, type) { VantaraToast.show(msg, type); }
