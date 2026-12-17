// Small client-side checks improve feedback; PHP repeats all important validation on the server.
(() => {
    const trackingCodePattern = /^TRK-[A-Z0-9]{6}$/;

    document.querySelectorAll('[data-track-code]').forEach((input) => {
        const validateTrackingCode = () => {
            input.value = input.value.trim().toUpperCase();
            input.setCustomValidity(
                input.value && !trackingCodePattern.test(input.value)
                    ? 'Enter a tracking code in the format TRK-XXXXXX.'
                    : ''
            );
        };

        input.addEventListener('input', validateTrackingCode);
        input.addEventListener('blur', validateTrackingCode);
    });

    document.querySelectorAll('[data-phone]').forEach((input) => {
        const validatePhone = () => {
            const digits = input.value.replace(/\D/g, '');
            const invalid = input.value && (digits.length < 9 || digits.length > 15);
            input.setCustomValidity(invalid ? 'Enter a phone number containing 9 to 15 digits.' : '');
        };

        input.addEventListener('input', validatePhone);
        input.addEventListener('blur', validatePhone);
    });

    document.querySelectorAll('[data-delivery-pin]').forEach((input) => {
        const validatePin = () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 4);
            input.setCustomValidity(
                input.value && !/^\d{4}$/.test(input.value)
                    ? 'Enter the four-digit customer PIN.'
                    : ''
            );
        };

        input.addEventListener('input', validatePin);
        input.addEventListener('blur', validatePin);
    });
})();
