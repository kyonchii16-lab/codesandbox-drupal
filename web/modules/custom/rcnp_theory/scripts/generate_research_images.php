<?php

/**
 * @file
 * Generates physics-themed illustration PNGs with GD and attaches them to the
 * research_area nodes (field_image). Re-runnable: regenerates and re-attaches.
 *
 * Run: drush php:script modules/custom/rcnp_theory/scripts/generate_research_images.php
 */

use Drupal\Core\File\FileSystemInterface;
use Drupal\file\Entity\File;

const RIMG_W = 1200;
const RIMG_H = 675;

/* ----------------------------- GD helpers ------------------------------- */

function rimg_hex(string $h): array {
  return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
}

/** Vertical gradient background + soft radial highlight. */
function rimg_background($im, string $h1, string $h2): void {
  [$r1, $g1, $b1] = rimg_hex($h1);
  [$r2, $g2, $b2] = rimg_hex($h2);
  for ($y = 0; $y < RIMG_H; $y++) {
    $t = $y / RIMG_H;
    $c = imagecolorallocate(
      $im,
      (int) ($r1 + ($r2 - $r1) * $t),
      (int) ($g1 + ($g2 - $g1) * $t),
      (int) ($b1 + ($b2 - $b1) * $t)
    );
    imagefilledrectangle($im, 0, $y, RIMG_W, $y, $c);
  }
  // Soft, subtle corner glow (top-right) — many very-transparent layers so it
  // only lightens the corner instead of forming an opaque disk.
  $gx = (int) (RIMG_W * 0.93);
  $gy = (int) (RIMG_H * 0.04);
  for ($i = 9; $i >= 1; $i--) {
    $alpha = min(126, 116 + $i);
    $col = imagecolorallocatealpha($im, 255, 255, 255, $alpha);
    $rad = $i * 50;
    imagefilledellipse($im, $gx, $gy, $rad, $rad, $col);
  }
  // Scattered particles.
  for ($i = 0; $i < 70; $i++) {
    $a = mt_rand(80, 118);
    $col = imagecolorallocatealpha($im, 255, 255, 255, $a);
    $r = mt_rand(1, 3);
    imagefilledellipse($im, mt_rand(0, RIMG_W), mt_rand(0, RIMG_H), $r, $r, $col);
  }
}

/** Glowing filled circle. */
function rimg_glow_circle($im, int $x, int $y, int $r, array $rgb): void {
  for ($i = 6; $i > 0; $i--) {
    $col = imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], 110 - $i * 8);
    imagefilledellipse($im, $x, $y, $r * 2 + $i * 10, $r * 2 + $i * 10, $col);
  }
  $solid = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
  imagefilledellipse($im, $x, $y, $r * 2, $r * 2, $solid);
  // Specular highlight.
  $hl = imagecolorallocatealpha($im, 255, 255, 255, 70);
  imagefilledellipse($im, $x - (int) ($r * 0.35), $y - (int) ($r * 0.35), $r, $r, $hl);
}

function rimg_thick_line($im, int $x1, int $y1, int $x2, int $y2, array $rgba): void {
  imagesetthickness($im, $rgba[4] ?? 3);
  $col = imagecolorallocatealpha($im, $rgba[0], $rgba[1], $rgba[2], $rgba[3]);
  imageline($im, $x1, $y1, $x2, $y2, $col);
  imagesetthickness($im, 1);
}

/* ----------------------------- Motifs ----------------------------------- */

/** Hadron physics: three color-charge quarks bound by gluon strings. */
function rimg_draw_hadron($im): void {
  $cx = (int) (RIMG_W / 2);
  $cy = (int) (RIMG_H / 2) + 10;
  $q = [
    [$cx - 190, $cy + 110],
    [$cx + 190, $cy + 110],
    [$cx, $cy - 200],
  ];
  // Gluon strings.
  rimg_thick_line($im, $q[0][0], $q[0][1], $q[1][0], $q[1][1], [255, 255, 255, 70, 9]);
  rimg_thick_line($im, $q[1][0], $q[1][1], $q[2][0], $q[2][1], [255, 255, 255, 70, 9]);
  rimg_thick_line($im, $q[2][0], $q[2][1], $q[0][0], $q[0][1], [255, 255, 255, 70, 9]);
  // Quarks in QCD colours (red, green, blue).
  rimg_glow_circle($im, $q[0][0], $q[0][1], 46, [226, 73, 90]);
  rimg_glow_circle($im, $q[1][0], $q[1][1], 46, [63, 181, 107]);
  rimg_glow_circle($im, $q[2][0], $q[2][1], 46, [80, 140, 246]);
}

/** Lattice QCD: a perspective grid of nodes connected by links. */
function rimg_draw_lattice($im): void {
  $cols = 7;
  $rows = 5;
  $x0 = 230;
  $y0 = 150;
  $dx = 130;
  $dy = 90;
  $skew = 34;
  $pts = [];
  for ($r = 0; $r < $rows; $r++) {
    for ($c = 0; $c < $cols; $c++) {
      $pts[$r][$c] = [$x0 + $c * $dx + $r * $skew, $y0 + $r * $dy];
    }
  }
  // Links.
  for ($r = 0; $r < $rows; $r++) {
    for ($c = 0; $c < $cols; $c++) {
      if ($c < $cols - 1) {
        rimg_thick_line($im, $pts[$r][$c][0], $pts[$r][$c][1], $pts[$r][$c + 1][0], $pts[$r][$c + 1][1], [255, 255, 255, 95, 2]);
      }
      if ($r < $rows - 1) {
        rimg_thick_line($im, $pts[$r][$c][0], $pts[$r][$c][1], $pts[$r + 1][$c][0], $pts[$r + 1][$c][1], [255, 255, 255, 95, 2]);
      }
    }
  }
  // Nodes.
  for ($r = 0; $r < $rows; $r++) {
    for ($c = 0; $c < $cols; $c++) {
      $accent = (($r + $c) % 4 === 0);
      $rgb = $accent ? [120, 235, 220] : [235, 245, 255];
      rimg_glow_circle($im, $pts[$r][$c][0], $pts[$r][$c][1], $accent ? 12 : 8, $rgb);
    }
  }
}

/** Nuclear structure: packed nucleons + a shell ring. */
function rimg_draw_nucleus($im): void {
  $cx = (int) (RIMG_W / 2);
  $cy = (int) (RIMG_H / 2);
  // Shell ring.
  imagesetthickness($im, 3);
  $ring = imagecolorallocatealpha($im, 255, 255, 255, 95);
  imageellipse($im, $cx, $cy, 620, 470, $ring);
  imagesetthickness($im, 1);
  // A nucleon travelling on the shell.
  rimg_glow_circle($im, $cx + 310, $cy - 30, 16, [255, 224, 150]);

  // Packed core: concentric rings of nucleons (alternating proton/neutron).
  $proton = [233, 92, 110];
  $neutron = [110, 170, 255];
  $i = 0;
  rimg_glow_circle($im, $cx, $cy, 30, $proton);
  foreach ([[95, 6], [165, 11]] as [$radius, $count]) {
    for ($k = 0; $k < $count; $k++) {
      $ang = (2 * M_PI * $k / $count) + ($radius * 0.01);
      $x = (int) ($cx + cos($ang) * $radius);
      $y = (int) ($cy + sin($ang) * $radius * 0.78);
      $rgb = ($i++ % 2) ? $proton : $neutron;
      rimg_glow_circle($im, $x, $y, 28, $rgb);
    }
  }
}

/* ----------------------------- Build ------------------------------------ */

$fs = \Drupal::service('file_system');
$dir = 'public://research';
$fs->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

$specs = [
  'Hadron Physics' => [
    'file' => 'hadron-physics',
    'colors' => ['14306b', '2f7df6'],
    'draw' => 'rimg_draw_hadron',
    'alt' => 'Three colour-charged quarks bound together by gluons.',
  ],
  'Lattice QCD' => [
    'file' => 'lattice-qcd',
    'colors' => ['0f3d3e', '2bb3a3'],
    'draw' => 'rimg_draw_lattice',
    'alt' => 'A discretised spacetime lattice of points connected by links.',
  ],
  'Nuclear Structure and Dynamics' => [
    'file' => 'nuclear-structure',
    'colors' => ['4a2c70', 'b06ab3'],
    'draw' => 'rimg_draw_nucleus',
    'alt' => 'A nucleus of protons and neutrons surrounded by a shell.',
  ],
];

$node_storage = \Drupal::entityTypeManager()->getStorage('node');

foreach ($specs as $title => $spec) {
  $nodes = $node_storage->loadByProperties(['type' => 'research_area', 'title' => $title]);
  if (!$nodes) {
    echo "SKIP: node not found for '$title'\n";
    continue;
  }
  /** @var \Drupal\node\NodeInterface $node */
  $node = reset($nodes);

  // Draw.
  $im = imagecreatetruecolor(RIMG_W, RIMG_H);
  imagealphablending($im, TRUE);
  imageantialias($im, TRUE);
  rimg_background($im, $spec['colors'][0], $spec['colors'][1]);
  $spec['draw']($im);

  $uri = $dir . '/' . $spec['file'] . '.png';
  $real = $fs->realpath($dir) . '/' . $spec['file'] . '.png';
  imagepng($im, $real);
  imagedestroy($im);

  // Reuse an existing File entity for this uri if present.
  $files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
  $file = $files ? reset($files) : File::create(['uri' => $uri, 'status' => 1]);
  $file->save();

  $node->set('field_image', ['target_id' => $file->id(), 'alt' => $spec['alt']]);
  $node->save();
  echo "attached image to '$title' -> $uri\n";
}

echo "DONE\n";
