function togglePasswordVisibility(inputId, button) {
  const passwordInput = document.getElementById(inputId);
  const icon = button.querySelector('.eye-icon'); 
  
  if (!passwordInput || !icon) return; 
  
  if (passwordInput.type === 'password') {
    passwordInput.type = 'text';
    icon.src = '../content/images/hidden_password.png'; 
    icon.alt = 'Hide';
    button.setAttribute('aria-label', 'Hide password');
  } else {
    passwordInput.type = 'password';
    icon.src = '../content/images/show_password.png';  
    icon.alt = 'Show';
    button.setAttribute('aria-label', 'Show password');
  }
}