/* My account: profile picture upload + show/hide password */
(function () {
  // Profile picture: check the file, then upload automatically
  var input = document.getElementById('avatarInput');
  var err = document.getElementById('clientErr');
  if (input) input.addEventListener('change', function () {
    var f = input.files[0];
    if (!f) return;
    var okType = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'].indexOf(f.type) !== -1;
    if (!okType || f.size > 5 * 1024 * 1024) {
      err.textContent = !okType ? 'Only JPG, PNG, WebP or GIF pictures are allowed.' : 'The picture is larger than 5MB.';
      err.hidden = false;
      input.value = '';
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }
    err.hidden = true;
    document.getElementById('avatarForm').submit();
  });

  // Show / hide password
  document.querySelectorAll('.toggle-pw').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var field = document.getElementById(btn.dataset.target);
      var show = field.type === 'password';
      field.type = show ? 'text' : 'password';
      btn.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
  });
})();