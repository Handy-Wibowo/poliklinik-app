<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Data Obat</title>
<style>
  body { font-family: sans-serif; font-size: 12px; color: #333; }
  h1 { font-size: 18px; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #999; padding: 6px 8px; text-align: left; }
  th { background: #2d4499; color: #fff; }
  td.num { text-align: right; }
</style>
</head>
<body>
<h1>Data Obat</h1>
<table>
  <thead>
    <tr>
      <th>Nama Obat</th>
      <th>Kemasan</th>
      <th>Harga</th>
      <th>Stok</th>
    </tr>
  </thead>
  <tbody>
    @foreach($obats as $obat)
    <tr>
      <td>{{ $obat->nama_obat }}</td>
      <td>{{ $obat->kemasan ?? '-' }}</td>
      <td class="num">Rp {{ number_format($obat->harga, 0, ',', '.') }}</td>
      <td class="num">{{ $obat->stok ?? 0 }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
</body>
</html>
