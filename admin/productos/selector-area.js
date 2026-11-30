(() => {
    const select = document.getElementById('area');
    if (!select || select.dataset.buscadorAreaInicializado === 'true') return;
    select.dataset.buscadorAreaInicializado = 'true';
    const soloBusqueda = select.hasAttribute('data-area-busqueda');

    const opciones = Array.from(select.options)
        .filter((opcion) => opcion.value && !opcion.disabled)
        .map((opcion) => ({
            id: opcion.value, nombre: opcion.textContent.trim(),
            corto: opcion.dataset.nombre || opcion.textContent.trim(),
            padre: opcion.dataset.padre || '0',
            principal: opcion.dataset.principal || opcion.textContent.trim(),
        }))
        .sort((a, b) => a.principal.localeCompare(b.principal, 'es')
            || Number(a.padre !== '0') - Number(b.padre !== '0')
            || a.corto.localeCompare(b.corto, 'es'));
    const contenedor = document.createElement('div');
    contenedor.className = 'selector-area-producto';
    const control = document.createElement('div');
    control.className = 'control-area-producto';
    const campo = document.createElement('input');
    campo.type = 'text';
    campo.id = 'buscar-area-producto';
    campo.placeholder = soloBusqueda ? 'Buscar área' : 'Busca o selecciona un área';
    campo.autocomplete = 'off';
    campo.required = select.required;
    campo.setAttribute('role', 'combobox');
    campo.setAttribute('aria-autocomplete', 'list');
    campo.setAttribute('aria-expanded', 'false');
    campo.setAttribute('aria-controls', 'opciones-area-producto');
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.textContent = '▾';
    boton.setAttribute('aria-label', 'Mostrar áreas');
    boton.setAttribute('aria-controls', 'opciones-area-producto');
    const lista = document.createElement('ul');
    lista.id = 'opciones-area-producto';
    lista.setAttribute('role', 'listbox');
    lista.setAttribute('aria-label', 'Áreas disponibles');
    lista.hidden = true;
    const estado = document.createElement('p');
    estado.className = 'estado-area-producto';
    estado.setAttribute('role', 'status');
    control.append(campo);
    if (!soloBusqueda) control.append(boton);
    contenedor.append(control, lista, estado);
    select.after(contenedor);
    select.labels[0]?.setAttribute('for', campo.id);
    select.hidden = true;
    select.required = false;

    let filtradas = [];
    let posicion = -1;
    const normalizar = (valor) => valor.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');

    function cerrar() {
        lista.hidden = true;
        campo.setAttribute('aria-expanded', 'false');
        campo.removeAttribute('aria-activedescendant');
        posicion = -1;
    }

    function sincronizar() {
        campo.value = opciones.find((opcion) => opcion.id === select.value)?.nombre ?? '';
        campo.setCustomValidity(select.value ? '' : 'Selecciona un área de la lista.');
    }

    function elegir(opcion) {
        select.value = opcion.id;
        sincronizar();
        campo.focus();
        cerrar();
        estado.textContent = '';
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    const abiertos = new Set();
    function mostrar(todas = false) {
        const termino = todas ? '' : normalizar(campo.value.trim());
        const grupos = new Map();
        opciones.forEach((opcion) => {
            const clave = opcion.padre !== '0' ? opcion.padre : opcion.id;
            if (!grupos.has(clave)) grupos.set(clave, { nombre: opcion.principal, padre: null, hijas: [] });
            const grupo = grupos.get(clave);
            if (opcion.padre === '0') grupo.padre = opcion;
            else grupo.hijas.push(opcion);
        });
        lista.replaceChildren();
        filtradas = [];
        posicion = -1;
        campo.removeAttribute('aria-activedescendant');
        function crearOpcion(opcion, elemento) {
            elemento.id = `area-producto-${filtradas.length}`;
            elemento.setAttribute('role', 'option');
            elemento.setAttribute('aria-selected', String(opcion.id === select.value));
            elemento.setAttribute('aria-label', opcion.nombre);
            elemento.textContent = opcion.corto;
            elemento.addEventListener('mousedown', (evento) => evento.preventDefault());
            elemento.addEventListener('click', () => elegir(opcion));
            filtradas.push(opcion);
        }
        grupos.forEach((grupo, clave) => {
            const coincidePadre = normalizar(grupo.nombre).includes(termino);
            const hijas = grupo.hijas.filter((opcion) => !termino || coincidePadre || normalizar(opcion.nombre).includes(termino));
            if (termino && !coincidePadre && !hijas.length) return;
            const fila = document.createElement('li');
            fila.className = 'fila-area-desplegable';
            fila.setAttribute('role', 'presentation');
            const nombre = document.createElement('div');
            nombre.className = 'nombre-area-seleccionable';
            if (grupo.padre) crearOpcion(grupo.padre, nombre);
            else { nombre.textContent = grupo.nombre; nombre.classList.add('area-no-seleccionable'); }
            fila.append(nombre);
            lista.append(fila);
            const abierta = abiertos.has(clave) || Boolean(termino);
            if (hijas.length) {
                const desplegar = document.createElement('button');
                desplegar.type = 'button';
                desplegar.className = 'desplegar-subareas';
                desplegar.textContent = abierta ? '▾' : '▸';
                desplegar.setAttribute('aria-label', `${abierta ? 'Ocultar' : 'Mostrar'} subáreas de ${grupo.nombre}`);
                desplegar.setAttribute('aria-expanded', String(abierta));
                desplegar.addEventListener('mousedown', (evento) => evento.preventDefault());
                desplegar.addEventListener('click', (evento) => {
                    evento.preventDefault();
                    evento.stopPropagation();
                    // Al buscar se muestran las coincidencias; al desplegar manualmente se conserva la lista completa.
                    if (abierta) abiertos.delete(clave);
                    else abiertos.add(clave);
                    mostrar(true);
                    lista.querySelector(`[data-grupo="${clave}"]`)?.focus();
                });
                desplegar.dataset.grupo = clave;
                fila.append(desplegar);
            }
            if (abierta) hijas.forEach((opcion) => {
                const elemento = document.createElement('li');
                elemento.className = 'opcion-subarea';
                crearOpcion(opcion, elemento);
                lista.append(elemento);
            });
        });
        lista.hidden = lista.children.length === 0;
        campo.setAttribute('aria-expanded', String(!lista.hidden));
        estado.textContent = lista.hidden ? 'No se encontraron áreas.' : '';
    }
    campo.addEventListener('input', () => {
        select.value = '';
        campo.setCustomValidity('Selecciona un área de la lista.');
        mostrar();
    });
    campo.addEventListener('click', () => mostrar(Boolean(select.value)));
    if (soloBusqueda) campo.addEventListener('focus', () => mostrar(Boolean(select.value)));
    boton.addEventListener('click', () => {
        campo.focus();
        if (lista.hidden) mostrar(true);
        else cerrar();
    });
    campo.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' || evento.key === 'Tab') {
            if (evento.key === 'Escape' && !lista.hidden) evento.preventDefault();
            cerrar();
        } else if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
            evento.preventDefault();
            if (lista.hidden) mostrar(Boolean(select.value));
            if (!filtradas.length) return;
            posicion = evento.key === 'ArrowDown'
                ? (posicion + 1) % filtradas.length
                : (posicion <= 0 ? filtradas.length : posicion) - 1;
            const elementos = Array.from(lista.querySelectorAll('[role="option"]'));
            elementos.forEach((elemento, indice) => {
                elemento.classList.toggle('activa', indice === posicion);
            });
            const activa = elementos[posicion];
            campo.setAttribute('aria-activedescendant', activa.id);
            activa.scrollIntoView({ block: 'nearest' });
        } else if (evento.key === 'Enter' && !lista.hidden) {
            evento.preventDefault();
            if (posicion >= 0) elegir(filtradas[posicion]);
        }
    });
    document.addEventListener('click', (evento) => {
        // El render del desplegable reemplaza el botón pulsado; la ruta original
        // permite reconocer el clic interno aunque ese nodo ya no esté conectado.
        if (!evento.composedPath().includes(contenedor)) cerrar();
    });
    contenedor.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && evento.target.classList.contains('desplegar-subareas')) {
            evento.preventDefault();
            campo.focus();
            cerrar();
        }
    });
    select.addEventListener('change', sincronizar);
    select.form.addEventListener('reset', () => {
        queueMicrotask(() => { sincronizar(); cerrar(); estado.textContent = ''; });
    });
    sincronizar();
})();
