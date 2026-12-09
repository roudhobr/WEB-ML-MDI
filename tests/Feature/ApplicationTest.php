<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Prediction;
use App\Services\MlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\EvaluationSeeder::class);
        Storage::fake('public');
    }

    public function test_dashboard_renders(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('FER2013 XAI')
            ->assertSee('Distribusi Emosi');
    }

    public function test_predict_page_renders(): void
    {
        $this->get('/deteksi')->assertOk()->assertSee('Upload Gambar');
    }

    public function test_history_and_evaluation_pages_render(): void
    {
        $this->get('/riwayat')->assertOk()->assertSee('Daftar Prediksi');
        $this->get('/evaluasi')->assertOk()->assertSee('Confusion Matrix');
        $this->get('/dokumentasi')->assertOk()->assertSee('Dokumentasi');
    }

    public function test_upload_without_file_is_rejected(): void
    {
        $this->from('/deteksi')
            ->post('/deteksi', [])
            ->assertRedirect('/deteksi')
            ->assertSessionHasErrors(['image']);
    }

    public function test_simulation_prediction_is_stored_and_displayed(): void
    {
        $file = UploadedFile::fake()->image('wajah.jpg', 320, 320);

        $response = $this->post('/deteksi', ['image' => $file]);

        $prediction = Prediction::first();

        $this->assertNotNull($prediction);
        $this->assertSame('simulasi', $prediction->engine);
        $this->assertCount(7, $prediction->probabilities);

        $response->assertRedirect(route('predictions.show', $prediction));

        $this->get(route('predictions.show', $prediction))
            ->assertOk()
            ->assertSee('Mode simulasi');
    }

    public function test_prediction_can_be_deleted(): void
    {
        $prediction = Prediction::create([
            'source' => 'upload',
            'engine' => 'simulasi',
            'original_file' => 'contoh.jpg',
            'predicted_class' => 'happy',
            'predicted_label' => 'Senang',
            'confidence' => 0.8,
            'probabilities' => ['happy' => 0.8],
        ]);

        $this->delete(route('predictions.destroy', $prediction))->assertRedirect(route('history.index'));

        $this->assertDatabaseMissing('predictions', ['id' => $prediction->id]);
    }

    public function test_evaluation_seeder_creates_example_metrics(): void
    {
        $evaluation = Evaluation::where('is_active', true)->first();

        $this->assertNotNull($evaluation);
        $this->assertTrue($evaluation->is_example);
        $this->assertGreaterThan(0.5, $evaluation->accuracy);
        $this->assertCount(7, $evaluation->matrix());
    }
}
