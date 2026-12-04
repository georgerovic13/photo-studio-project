const toggle = document.querySelector('[data-two-factor-toggle]');

toggle?.addEventListener('click', () => {
    const codeGroup = document.querySelector('[data-two-factor-code-group]');
    const recoveryGroup = document.querySelector('[data-two-factor-recovery-group]');
    const codeInput = document.querySelector('#code');
    const recoveryInput = document.querySelector('#recovery_code');
    const useRecovery = !codeGroup.hidden;

    codeGroup.hidden = useRecovery;
    recoveryGroup.hidden = !useRecovery;
    codeInput.disabled = useRecovery;
    codeInput.required = !useRecovery;
    recoveryInput.disabled = !useRecovery;
    recoveryInput.required = useRecovery;
    toggle.textContent = useRecovery
        ? 'Use an authenticator code instead'
        : 'Use a recovery code instead';
});
