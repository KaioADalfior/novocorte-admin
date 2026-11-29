import Alpine from 'alpinejs';
import qrcode from 'qrcode-generator';

// Avisos (sucesso/erro) no canto da tela.
Alpine.data('toaster', (initial = []) => ({
    items: [],
    init() {
        initial.forEach((t) => this.push(t));
        window.addEventListener('toast', (e) => this.push(e.detail));
    },
    push({ type = 'success', message = '' }) {
        if (!message) return;
        const id = Date.now() + Math.random();
        this.items.push({ id, type, message });
        setTimeout(() => this.dismiss(id), 6000);
    },
    dismiss(id) {
        this.items = this.items.filter((i) => i.id !== id);
    },
}));

// QR code do autenticador, gerado no próprio navegador (o segredo não sai daqui).
Alpine.data('totpQr', (uri) => ({
    svg: '',
    init() {
        const qr = qrcode(0, 'M');
        qr.addData(uri);
        qr.make();
        this.svg = qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
    },
}));

// Copiar para a área de transferência (senha temporária, códigos de recuperação).
Alpine.data('copyText', (text) => ({
    copied: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text);
            this.copied = true;
            setTimeout(() => (this.copied = false), 2000);
        } catch (e) { /* navegador sem permissão: o texto continua visível para copiar à mão */ }
    },
}));

window.Alpine = Alpine;
Alpine.start();
