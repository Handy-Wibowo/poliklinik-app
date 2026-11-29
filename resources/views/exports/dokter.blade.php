<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Data Dokter</title>
<style>
  body { font-family: sans-serif; font-size: 12px; color: #333; }
  h1 { font-size: 18px; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #999; padding: 6px 8px; text-align: left; }
  th { background: #2d4499; color: #fff; }
</style>
</head>
<body>
<h1>Data Dokter</h1>
<table>
  <thead>
    <tr>
      <th>Nama</th>
      <th>Email</th>
      <th>No KTP</th>
      <th>No HP</th>
      <th>Alamat</th>
      <th>Poli</th>
    </tr>
  </thead>
  <tbody>
    @foreach($dokters as $dokter)
    <tr>
      <td>{{ $dokter->nama }}</td>
      <td>{{ $dokter->email }}</td>
      <td>{{ $dokter->no_ktp ?? '-' }}</td>
      <td>{{ $dokter->no_hp ?? '-' }}</td>
      <td>{{ $dokter->alamat ?? '-' }}</td>
      <td>{{ $dokter->poli?->nama_poli ?? '-' }}</td>
    </tr>
    @endforeach
  </tbody>
</table>
</body>
</html>
