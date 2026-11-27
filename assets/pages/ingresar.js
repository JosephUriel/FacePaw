const loginPassword = document.getElementById('password');
const loginPasswordToggle = document.querySelector('.login-password-toggle');

loginPasswordToggle.hidden = false;
loginPasswordToggle.addEventListener('click', () => {
    const showPassword = loginPassword.type === 'password';
    loginPassword.type = showPassword ? 'text' : 'password';
    loginPasswordToggle.textContent = showPassword ? 'Ocultar' : 'Mostrar';
});
