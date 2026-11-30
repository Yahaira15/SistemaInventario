(() => {
    const formulario = document.getElementById('formulario-area');
    const botonCrear = document.getElementById('boton-crear-area');
    const botonCancelar = document.getElementById('boton-cancelar-area');
    const campoNombre = document.getElementById('nombre-area');
    const configuracion = JSON.parse(document.getElementById('config-areas').textContent);
    const estaEditando = configuracion.estaEditando;
    const lista = document.getElementById('lista-subareas');
    const agregar = document.getElementById('agregar-subarea');
    const estado = document.getElementById('estado-subareas');
    let siguiente = lista.children.length;
    const plantilla = lista.firstElementChild.cloneNode(true);
    agregar.addEventListener('click', () => {
        const fila = plantilla.cloneNode(true);
        const indice = siguiente++;
        fila.querySelectorAll('[name]').forEach((campo) => {
            campo.name = campo.name.replace(/subareas\[\d+\]/, `subareas[${indice}]`);
            if (campo.name.endsWith('[estado]')) campo.value = 'ACTIVO';
            else campo.value = '';
        });
        const nombre = fila.querySelector('input[type="text"]');
        nombre.id = `subarea-${indice}`;
        nombre.setAttribute('aria-label', `Nombre de la subárea ${indice + 1}`);
        lista.append(fila);
        nombre.focus();
        estado.textContent = 'Campo de subárea agregado.';
    });
    lista.addEventListener('click', (evento) => {
        const boton = evento.target.closest('.quitar-subarea');
        if (!boton) return;
        boton.closest('.fila-subarea').remove();
        estado.textContent = 'Subárea retirada del formulario. Guarda para aplicar el cambio.';
        agregar.focus();
    });

    const mostrarFormulario = () => {
        formulario.hidden = false;
        botonCrear.setAttribute('aria-expanded', 'true');
        botonCrear.innerHTML = '<span aria-hidden="true">×</span> Cerrar';
        campoNombre.focus();
        formulario.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    const ocultarFormulario = () => {
        formulario.hidden = true;
        botonCrear.setAttribute('aria-expanded', 'false');
        botonCrear.innerHTML = '<span aria-hidden="true">+</span> Crear';
        botonCrear.focus();
    };

    botonCrear.addEventListener('click', (evento) => {
        evento.preventDefault();

        if (estaEditando) {
            window.location.href = '/sistemaInventario/administracion/areas';
            return;
        }

        formulario.hidden ? mostrarFormulario() : ocultarFormulario();
    });
    if (botonCancelar) {
        botonCancelar.addEventListener('click', (evento) => {
            evento.preventDefault();
            ocultarFormulario();
        });
    }
})();
