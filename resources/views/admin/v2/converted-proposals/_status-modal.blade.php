{{-- Confirmação de mudança de estado, com a escolha de avisar ou não o cliente
     por email. Partilhado pelo detalhe e pelo kanban:
     askStatusChange({status, from, hasEmail, title, askNotify = true, message, notifyLabel, hint}) => Promise<{confirmed, notify, motivo}> (motivo só ao cancelar, obrigatório)
     askNotify=false esconde a opção do email; message substitui o texto da pergunta. --}}
<div class="modal fade" id="statusChangeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="scmTitle">Mudar estado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="scmText" class="mb-3"></p>
                <div class="form-check" id="scmNotifyRow">
                    <input class="form-check-input" type="checkbox" id="scmNotify">
                    <label class="form-check-label" for="scmNotify" id="scmNotifyLabel">Enviar email ao cliente</label>
                </div>
                <div class="form-text" id="scmHint"></div>
                <div class="mt-3 d-none" id="scmMotivoRow">
                    <label for="scmMotivo" class="form-label fw-semibold">Motivo do cancelamento <span class="text-danger">*</span></label>
                    <textarea id="scmMotivo" class="form-control" rows="3" maxlength="1000" placeholder="Obrigatório. O angariador vê este motivo e a comissão deixa de existir."></textarea>
                    <div class="invalid-feedback">Indique o motivo do cancelamento.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary-modern" id="scmConfirm">Confirmar</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    // Etapas em que, por omissão, não se propõe avisar o cliente.
    const SILENT = @json(\App\Models\ConvertedProposal::SILENT_BY_DEFAULT);

    window.askStatusChange = function ({ status, from, hasEmail, title, askNotify = true, message, notifyLabel, hint }) {
        return new Promise(resolve => {
            const el = document.getElementById('statusChangeModal');
            const modal = bootstrap.Modal.getOrCreateInstance(el);
            const notify = document.getElementById('scmNotify');
            const cancelling = status === 'Cancelada';

            document.getElementById('scmTitle').textContent = cancelling ? 'Cancelar o processo' : 'Mudar o estado';
            const text = document.getElementById('scmText');
            if (message) {
                text.textContent = message;
                if (title) text.insertAdjacentHTML('afterbegin', '<strong></strong><br>');
            } else {
                text.innerHTML = (title ? '<strong></strong><br>' : '') +
                    (cancelling ? 'Cancelar este processo?' : (from ? 'De <strong class="from"></strong> para <strong class="to"></strong>?' : 'Mudar para <strong class="to"></strong>?'));
                text.querySelector('.from')?.append(from);
                text.querySelector('.to')?.append(status);
            }
            if (title) text.querySelector('strong').textContent = title;

            document.getElementById('scmNotifyRow').classList.toggle('d-none', !askNotify);
            document.getElementById('scmNotifyLabel').textContent = notifyLabel || 'Enviar email ao cliente';
            notify.disabled = !hasEmail;
            notify.checked = askNotify && hasEmail && !SILENT.includes(status);
            document.getElementById('scmHint').textContent = !askNotify ? (hint || '') : (hasEmail
                ? (hint || (SILENT.includes(status) ? 'Etapa de burocracia interna: por omissão não se avisa o cliente.' : ''))
                : 'O cliente não tem email registado.');

            const motivoRow = document.getElementById('scmMotivoRow');
            const motivo = document.getElementById('scmMotivo');
            motivoRow.classList.toggle('d-none', !cancelling);
            motivo.value = '';
            motivo.classList.remove('is-invalid');

            let confirmed = false;
            const confirmBtn = document.getElementById('scmConfirm');
            const onConfirm = () => {
                if (cancelling && motivo.value.trim().length < 3) {
                    motivo.classList.add('is-invalid');
                    motivo.focus();
                    return;
                }
                confirmed = true;
                modal.hide();
            };
            const onHidden = () => {
                confirmBtn.removeEventListener('click', onConfirm);
                el.removeEventListener('hidden.bs.modal', onHidden);
                resolve({ confirmed, notify: confirmed && askNotify && notify.checked, motivo: confirmed && cancelling ? motivo.value.trim() : null });
            };
            confirmBtn.addEventListener('click', onConfirm);
            el.addEventListener('hidden.bs.modal', onHidden);
            modal.show();
        });
    };
})();
</script>
@endpush
