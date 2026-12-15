import Alpine from 'alpinejs';

// Estado del menú lateral, tomado de TailAdmin: en pantallas grandes se
// recuerda si está expandido; en celulares se abre sobre el contenido.
Alpine.store('menu', {
    expandido: true,
    abiertoMovil: false,

    init() {
        this.expandido = localStorage.getItem('menuExpandido') !== 'false';
    },

    alternar() {
        if (window.innerWidth >= 1280) {
            this.expandido = !this.expandido;
            localStorage.setItem('menuExpandido', this.expandido);
        } else {
            this.abiertoMovil = !this.abiertoMovil;
        }
    },

    get visible() {
        return this.expandido || this.abiertoMovil;
    },
});

window.Alpine = Alpine;
Alpine.start();
