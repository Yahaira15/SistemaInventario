document.querySelectorAll('.usuario-encabezado').forEach((desplegable) => {
    const imagen = desplegable.querySelector('.usuario-avatar-imagen');
    const iniciales = desplegable.querySelector('.usuario-avatar-iniciales');
    if (imagen) {
        const mostrarImagen = (disponible) => {
            imagen.hidden = !disponible;
            if (iniciales) iniciales.hidden = disponible;
        };
        imagen.addEventListener('load', () => mostrarImagen(true));
        imagen.addEventListener('error', () => mostrarImagen(false));
        if (imagen.complete) mostrarImagen(imagen.naturalWidth > 0);
    }
    document.addEventListener('click', (evento) => {
        if (!desplegable.contains(evento.target)) desplegable.open = false;
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && desplegable.open) {
            desplegable.open = false;
            desplegable.querySelector('summary').focus();
        }
    });
});
