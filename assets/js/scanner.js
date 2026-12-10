// Scanner IA : reconnaît l'objet sur la photo avec MobileNet (TensorFlow.js), directement dans le navigateur

const fileInput = document.getElementById('file');
const photo = document.getElementById('photo');
const placeholder = document.getElementById('placeholder');
const statusText = document.getElementById('status');
const guesses = document.getElementById('guesses');
const hiddenFields = document.getElementById('hidden-fields');
const sendButton = document.getElementById('send');
let model = null;

// Ajoute un champ caché au formulaire (ce que l'IA a vu, envoyé au serveur PHP)
function addHidden(name, value) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    hiddenFields.appendChild(input);
}

// 1. On charge le modèle une seule fois, au chargement de la page
//    (calcul sur le processeur "cpu" : fonctionne sur tous les PC, une photo suffit)
tf.setBackend('cpu')
    .then(() => mobilenet.load({ version: 2, alpha: 1.0 }))
    .then((loaded) => {
        model = loaded;
        statusText.textContent = "L'IA est prête. Prends une photo de ton déchet.";
        // Si une photo a déjà été choisie pendant le chargement, on l'analyse maintenant
        if (photo.getAttribute('src') && photo.complete) {
            classify();
        }
    })
    .catch(() => {
        statusText.textContent = "Impossible de charger l'IA : vérifie ta connexion Internet.";
    });

// 2. Quand l'utilisateur choisit une photo, on l'affiche
fileInput.addEventListener('change', () => {
    const file = fileInput.files[0];
    if (!file) return;
    stopCamera();
    photo.src = URL.createObjectURL(file);
    placeholder.hidden = true;
    sendButton.disabled = true;
    guesses.innerHTML = '';
    statusText.textContent = 'Analyse en cours…';
});

// 2 bis. Scan en direct avec la caméra (webcam du PC ou caméra du téléphone)
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const cameraButton = document.getElementById('camera');
let stream = null;

function stopCamera() {
    if (stream) {
        stream.getTracks().forEach((track) => track.stop());
        stream = null;
    }
    video.hidden = true;
    cameraButton.textContent = '📸 Caméra';
}

cameraButton.addEventListener('click', async () => {
    // 1er clic : on ouvre la caméra
    if (!stream) {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        } catch (err) {
            statusText.textContent = "Impossible d'ouvrir la caméra : autorise l'accès ou importe une photo.";
            return;
        }
        video.srcObject = stream;
        video.hidden = false;
        photo.removeAttribute('src');
        placeholder.hidden = true;
        guesses.innerHTML = '';
        sendButton.disabled = true;
        cameraButton.textContent = '📷 Capturer';
        statusText.textContent = "Place ton déchet devant la caméra puis clique sur Capturer.";
        return;
    }
    // 2e clic : on prend la photo (image de la vidéo copiée dans un canvas)
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    stopCamera();
    statusText.textContent = 'Analyse en cours…';
    photo.src = canvas.toDataURL('image/jpeg'); // déclenche l'analyse par l'IA
});

// 3. Quand la photo est affichée, l'IA la classe et donne ses 3 meilleures réponses
async function classify() {
    if (!model) {
        statusText.textContent = "L'IA charge encore, la photo sera analysée dans un instant…";
        return;
    }
    const predictions = await model.classify(photo, 3);
    guesses.innerHTML = '';
    hiddenFields.innerHTML = '';
    predictions.forEach((p) => {
        const percent = Math.round(p.probability * 100);
        const li = document.createElement('li');
        li.innerHTML = '<span></span><span class="bar"><i></i></span><b></b>';
        li.children[0].textContent = p.className;
        li.querySelector('i').style.width = percent + '%';
        li.children[2].textContent = percent + ' %';
        guesses.appendChild(li);
        addHidden('labels[]', p.className);
        addHidden('probas[]', p.probability);
    });
    statusText.textContent = "Voici ce que l'IA voit :";
    sendButton.disabled = false;
}

photo.addEventListener('load', classify);
