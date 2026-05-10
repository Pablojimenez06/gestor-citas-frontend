let citaIdAEliminar = null;
let formularioAEliminar = null;

function confirmarEliminar(citaId, formulario) {
    citaIdAEliminar = citaId;
    formularioAEliminar = formulario;
    const modal = new bootstrap.Modal(document.getElementById('modalConfirmar'));
    modal.show();
}

document.addEventListener('DOMContentLoaded', function() {
    const btnConfirmar = document.getElementById('btnConfirmarEliminar');
    if (btnConfirmar) {
        btnConfirmar.addEventListener('click', function() {
            if (formularioAEliminar) {
                formularioAEliminar.submit();
            }
        });
    }
});

let formularioACancelar = null;

function confirmarCancelar(formulario) {
    formularioACancelar = formulario;
    const modal = new bootstrap.Modal(document.getElementById('modalCancelar'));
    modal.show();
}

document.addEventListener('DOMContentLoaded', function() {
    const btnCancelar = document.getElementById('btnConfirmarCancelar');
    if (btnCancelar) {
        btnCancelar.addEventListener('click', function() {
            if (formularioACancelar) {
                formularioACancelar.submit();
            }
        });
    }
});