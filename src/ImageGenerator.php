
<?php

class ImageGenerator
{
    private $config;

    public function __construct($config)
    {
        $this->config = $config;
    }

    /**
     * Generate puzzle images.
     */
    public function generate($imagePath = null)
    {
        if ($imagePath === null) {
            $imagePath = $this->getRandomImage();
        }

        $source = $this->loadImage($imagePath);

        $width = (int) $this->config['width'];
        $height = (int) $this->config['height'];
        $size = (int) $this->config['piece_size'];

        $background = imagecreatetruecolor($width, $height);

        $this->resizeImage($source, $background, $width, $height);

        imagedestroy($source);

        // Puzzle position
        $pieceWidth = $size + (int) round($size * 0.22);
        $radius = (int) round($size * 0.22);

        $targetX = random_int(90, $width - $pieceWidth - 10);
        $targetY = random_int(25, $height - $size - 15);

        // Create transparent puzzle piece
        $piece = imagecreatetruecolor($pieceWidth, $size);

        imagealphablending($piece, false);
        imagesavealpha($piece, true);

        $transparent = imagecolorallocatealpha($piece, 0, 0, 0, 127);
        imagefill($piece, 0, 0, $transparent);

        // Copy puzzle piece from background
        imagecopy(
            $piece,
            $background,
            0,
            0,
            $targetX,
            $targetY,
            $pieceWidth,
            $size
        );

        // Create puzzle hole
        $holeColor = imagecolorallocatealpha($background, 0, 0, 0, 65);

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $pieceWidth; $x++) {

                $insideRectangle = ($x < $size);

                $circleX = $size;
                $circleY = (int) ($size / 2);

                $distance = sqrt(
                    pow($x - $circleX, 2) +
                    pow($y - $circleY, 2)
                );

                $insideCircle = ($distance <= $radius);

                if ($insideRectangle || $insideCircle) {
                    imagesetpixel(
                        $background,
                        $targetX + $x,
                        $targetY + $y,
                        $holeColor
                    );
                } else {
                    imagesetpixel($piece, $x, $y, $transparent);
                }
            }
        }

        // Draw puzzle hole border
$borderColor = imagecolorallocatealpha($background, 255, 255, 255, 15);

for ($y = 0; $y < $size; $y++) {
    for ($x = 0; $x < $pieceWidth; $x++) {

        $distance = sqrt(
            pow($x - $size, 2) +
            pow($y - (int) ($size / 2), 2)
        );

        $inside = ($x < $size) || ($distance <= $radius);

        if (!$inside) {
            continue;
        }

        $isBorder = false;

        $neighbors = [
            [$x - 1, $y],
            [$x + 1, $y],
            [$x, $y - 1],
            [$x, $y + 1]
        ];

        foreach ($neighbors as $neighbor) {

            $nx = $neighbor[0];
            $ny = $neighbor[1];

            if ($nx < 0 || $nx >= $pieceWidth || $ny < 0 || $ny >= $size) {
                $isBorder = true;
                break;
            }

            $neighborDistance = sqrt(
                pow($nx - $size, 2) +
                pow($ny - (int) ($size / 2), 2)
            );

            $neighborInside = ($nx < $size) || ($neighborDistance <= $radius);

            if (!$neighborInside) {
                $isBorder = true;
                break;
            }
        }

        if ($isBorder) {
            imagesetpixel(
                $background,
                $targetX + $x,
                $targetY + $y,
                $borderColor
            );
        }
    }
}
        return [
            'background' => $background,
            'piece' => $piece,
            'target_x' => $targetX,
            'target_y' => $targetY,
            'piece_width' => $pieceWidth,
            'piece_height' => $size
        ];
    }

    /**
     * Get a random image from the image directory.
     */
    private function getRandomImage()
    {
        $directory = rtrim($this->config['image_path'], '/\\');

        $extensions = $this->config['allowed_types'];
        $images = [];

        foreach ($extensions as $extension) {
            $files = glob($directory . '/*.' . $extension);

            if ($files) {
                $images = array_merge($images, $files);
            }
        }

        if (empty($images)) {
            throw new RuntimeException('No CAPTCHA images found.');
        }

        return $images[array_rand($images)];
    }

    /**
     * Load source image.
     */
    private function loadImage($path)
    {
        $info = getimagesize($path);

        if (!$info) {
            throw new RuntimeException('Invalid image file.');
        }

        switch ($info[2]) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($path);

            case IMAGETYPE_PNG:
                return imagecreatefrompng($path);

            default:
                throw new RuntimeException('Unsupported image type.');
        }
    }

    /**
     * Resize and crop source image.
     */
    private function resizeImage($source, $destination, $width, $height)
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        $scale = max(
            $width / $sourceWidth,
            $height / $sourceHeight
        );

        $newWidth = (int) ceil($sourceWidth * $scale);
        $newHeight = (int) ceil($sourceHeight * $scale);

        $cropX = (int) (($newWidth - $width) / 2);
        $cropY = (int) (($newHeight - $height) / 2);

        $resized = imagecreatetruecolor($newWidth, $newHeight);

        imagecopyresampled(
            $resized,
            $source,
            0,
            0,
            0,
            0,
            $newWidth,
            $newHeight,
            $sourceWidth,
            $sourceHeight
        );

        imagecopy(
            $destination,
            $resized,
            0,
            0,
            $cropX,
            $cropY,
            $width,
            $height
        );

        imagedestroy($resized);
    }
}
