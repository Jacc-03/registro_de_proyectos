function previewPhoto() {
    const fileInput = document.getElementById('profile_photo');
    const previewImg = document.getElementById('photo-preview');

    if (!fileInput || !previewImg) return;

    const file = fileInput.files[0];
    const reader = new FileReader();

    reader.onloadend = function() {
        previewImg.src = reader.result;
    };

    if (file) {
        reader.readAsDataURL(file);
    }
}
