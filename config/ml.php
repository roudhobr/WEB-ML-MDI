<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Layanan Inferensi Python (FastAPI)
    |--------------------------------------------------------------------------
    | Proyek ini memakai model DeepFace (FaceNet) yang dilatih pada notebook
    | Tugas_XAI_FER2013_DeepFace.ipynb. Model dijalankan oleh microservice
    | Python di folder /ml dan dipanggil oleh Laravel lewat HTTP.
    */
    'service_url' => rtrim((string) env('ML_SERVICE_URL', 'http://127.0.0.1:8001'), '/'),

    // Batas waktu (detik) untuk satu permintaan prediksi + Grad-CAM + LIME.
    'timeout' => (int) env('ML_TIMEOUT', 180),

    // Jika layanan Python mati / model belum diekspor, aplikasi tetap bisa
    // dipakai dengan hasil simulasi yang ditandai jelas di antarmuka.
    'fallback' => filter_var(env('ML_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),

    // Lokasi artefak model (weights, classes, metrics).
    'artifacts_path' => storage_path('app/ml'),

    'weights_path' => (string) env(
        'ML_WEIGHTS',
        base_path('ml/artifacts/fer_deepface_facenet_weights.h5')
    ),

    // Label kelas FER2013 sesuai urutan folder dataset (alfabetis).
    'classes' => [
        'angry',
        'disgust',
        'fear',
        'happy',
        'neutral',
        'sad',
        'surprise',
    ],
];
