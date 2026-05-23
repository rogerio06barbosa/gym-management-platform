function updatePreviewName() {
  const first = document.getElementById('firstname').value.trim();
  const last = document.getElementById('lastname').value.trim();
  document.getElementById('preview-fullname').textContent = first + ' ' + last;
}

function previewImage(input) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const container = document.getElementById('avatar-container');
      container.innerHTML = `<img id="avatar-img" src="${e.target.result}" alt="Profile Photo" class="profile-avatar-img">`;
      document.getElementById('btn-remove-photo').style.display = 'inline-block';
      document.getElementById('remove_photo').value = '0';
    };
    reader.readAsDataURL(input.files[0]);
  }
}

function removeUploadedPhoto() {
  const container = document.getElementById('avatar-container');
  const first = document.getElementById('firstname').value.trim() || 'A';
  const last = document.getElementById('lastname').value.trim() || 'B';
  const initials = (first.charAt(0) + last.charAt(0)).toUpperCase();
  
  container.innerHTML = `<span id="avatar-initials">${initials}</span>`;
  document.getElementById('profile_photo').value = '';
  document.getElementById('btn-remove-photo').style.display = 'none';
  document.getElementById('remove_photo').value = '1';
}