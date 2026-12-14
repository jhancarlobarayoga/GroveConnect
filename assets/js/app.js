// Small JavaScript helpers for GroveConnect forms.

// Confirm actions that can remove or change records.
var confirmForms = document.querySelectorAll('form[data-confirm]');
for (var i = 0; i < confirmForms.length; i++) {
    confirmForms[i].addEventListener('submit', function (event) {
        var message = this.getAttribute('data-confirm') || 'Continue?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
}

// Show selected images before the form is submitted.
var imageInputs = document.querySelectorAll('input[type="file"][data-image-input]');
for (var j = 0; j < imageInputs.length; j++) {
    imageInputs[j].addEventListener('change', function () {
        var input = this;
        var target = input.dataset.preview ? document.querySelector(input.dataset.preview) : null;
        var files = input.files;
        var limit = Number(input.dataset.maxFiles || 5);
        var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

        if (!target) return;
        target.innerHTML = '';

        if (files.length > limit) {
            window.alert('Select no more than ' + limit + ' images.');
            input.value = '';
            return;
        }

        for (var k = 0; k < files.length; k++) {
            if (allowedTypes.indexOf(files[k].type) === -1) {
                window.alert('Only JPG, PNG, or WEBP images are accepted.');
                input.value = '';
                target.innerHTML = '';
                return;
            }

            var image = document.createElement('img');
            image.alt = 'Selected image';
            image.src = URL.createObjectURL(files[k]);
            target.appendChild(image);
        }
    });
}

// Prevent accidental double submissions.
var submitForms = document.querySelectorAll('form[data-disable-on-submit]');
for (var n = 0; n < submitForms.length; n++) {
    submitForms[n].addEventListener('submit', function () {
        var button = this.querySelector('button[type="submit"], button:not([type])');
        if (button) {
            button.disabled = true;
            button.textContent = 'Please wait';
        }
    });
}
