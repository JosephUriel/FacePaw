const loginPassword = document.getElementById('password');
const loginPasswordToggle = document.querySelector('.login-password-toggle');
const showLabel = loginPasswordToggle.textContent;

loginPasswordToggle.hidden = false;
loginPasswordToggle.addEventListener('click', () => {
    const showPassword = loginPassword.type === 'password';
    loginPassword.type = showPassword ? 'text' : 'password';
    loginPasswordToggle.textContent = showPassword ? loginPasswordToggle.dataset.hideLabel : showLabel;
});
