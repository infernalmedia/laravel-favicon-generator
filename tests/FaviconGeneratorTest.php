<?php

// phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps

namespace InfernalMedia\LaravelFaviconGenerator\Tests;

use Illuminate\Support\Facades\File;
use InfernalMedia\LaravelFaviconGenerator\LaravelFaviconGenerator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * @see LaravelFaviconGenerator
 */
#[Group('favicon-generator')]
final class FaviconGeneratorTest extends TestCase
{
    private string $testImagePath;

    private string $testSvgPath;

    private string $outputDir;

    protected function setUp(): void
    {
        parent::setUp();

        config(['favicon-generator.output_path' => 'favicon-test']);

        $this->testImagePath = sys_get_temp_dir().'/test-favicon-source.png';
        $this->testSvgPath = sys_get_temp_dir().'/test-favicon-source.svg';
        $this->outputDir = public_path('favicon-test');

        File::deleteDirectory($this->outputDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->outputDir);
        File::delete($this->testImagePath);
        File::delete($this->testSvgPath);

        parent::tearDown();
    }

    #[Test]
    public function it_generates_favicons(): void
    {
        $this->createTestImage();

        $generatedFiles = (new LaravelFaviconGenerator)->generate($this->testImagePath);

        $this->assertNotEmpty($generatedFiles);
        $this->assertDirectoryExists($this->outputDir);
        $this->assertFileExists(public_path('favicon-test/favicon.ico'));
        $this->assertFileExists(public_path('favicon-test/favicon-96x96.png'));
        $this->assertFileExists(public_path('favicon-test/apple-touch-icon.png'));
        $this->assertFileExists(public_path('favicon-test/site.webmanifest'));
    }

    #[Test]
    public function it_throws_an_exception_when_the_source_image_is_missing(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new LaravelFaviconGenerator)->generate('/non/existent/image.png');
    }

    #[Test]
    public function it_generates_favicons_from_an_svg_source(): void
    {
        $this->requireImagickSvg();

        file_put_contents(
            $this->testSvgPath,
            '<svg xmlns="http://www.w3.org/2000/svg" width="1024" height="1024" viewBox="0 0 1024 1024"><rect width="1024" height="1024" fill="#ff0000"/></svg>',
        );

        $generatedFiles = (new LaravelFaviconGenerator)->generate($this->testSvgPath);

        $this->assertContains('favicon-test/favicon.svg', $generatedFiles);
        // SVG sources are copied verbatim, not wrapped in a PNG data URI.
        $this->assertStringNotContainsString(
            'data:image/png',
            (string) file_get_contents(public_path('favicon-test/favicon.svg')),
        );
        $this->assertFileExists(public_path('favicon-test/favicon.ico'));
    }

    #[Test]
    public function it_rasterizes_small_svg_sources_at_a_higher_density(): void
    {
        $this->requireImagickSvg();

        // viewBox only (no intrinsic size): renders below the target size
        // at the default density and must be re-rendered denser.
        file_put_contents(
            $this->testSvgPath,
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#ff0000"/></svg>',
        );

        $generator = new LaravelFaviconGenerator;
        $method = new \ReflectionMethod($generator, 'decodeSvgSource');
        $image = $method->invoke($generator, $this->testSvgPath);

        $this->assertGreaterThanOrEqual(640, $image->width());
    }

    private function requireImagickSvg(): void
    {
        if (! extension_loaded('imagick') || \Imagick::queryFormats('SVG') === []) {
            $this->markTestSkipped('Imagick with an SVG delegate is required.');
        }
    }

    private function createTestImage(): void
    {
        $image = imagecreatetruecolor(100, 100);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));
        imagepng($image, $this->testImagePath);
        imagedestroy($image);
    }
}
