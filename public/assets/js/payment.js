// public/assets/js/payment.js
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('paymentForm');
    if (!form) return;

    const amountDue = Number(form.dataset.amountDue || 0);
    const methodTunai = document.getElementById('methodTunai');
    const methodQris = document.getElementById('methodQris');
    const tunaiPanel = document.getElementById('tunaiPanel');
    const qrisPanel = document.getElementById('qrisPanel');
    const amountPaidInput = document.getElementById('amountPaid');
    const changeDisplay = document.getElementById('changeDisplay');
    const qrisVerified = document.getElementById('qrisVerified');
    const confirmBtn = document.getElementById('confirmPayBtn');

    const formatRupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');

    function updateState() {
        if (methodTunai.checked) {
            tunaiPanel.classList.remove('d-none');
            qrisPanel.classList.add('d-none');
            qrisVerified.required = false;

            const paid = Number(amountPaidInput.value || 0);
            const change = paid - amountDue;
            if (change < 0) {
                changeDisplay.textContent = 'Uang kurang ' + formatRupiah(Math.abs(change));
                changeDisplay.className = 'fs-6 text-danger fw-bold';
                confirmBtn.disabled = true;
            } else {
                changeDisplay.textContent = formatRupiah(change);
                changeDisplay.className = 'fs-5 text-primary';
                confirmBtn.disabled = false;
            }
        } else {
            tunaiPanel.classList.add('d-none');
            qrisPanel.classList.remove('d-none');
            qrisVerified.required = true;
            confirmBtn.disabled = !qrisVerified.checked;
        }
    }

    methodTunai.addEventListener('change', updateState);
    methodQris.addEventListener('change', updateState);
    amountPaidInput.addEventListener('input', updateState);
    qrisVerified.addEventListener('change', updateState);

    document.querySelectorAll('.quick-cash').forEach((btn) => {
        btn.addEventListener('click', () => {
            amountPaidInput.value = btn.dataset.value;
            updateState();
        });
    });

    updateState();
});
