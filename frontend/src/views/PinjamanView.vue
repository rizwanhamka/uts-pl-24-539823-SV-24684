<script setup>
import { ref, onMounted } from 'vue'
import http from '../api/http'

const daftar = ref([])
const pesan = ref('')
const galat = ref('')

async function muat() {
  const { data } = await http.get('/peminjaman')
  daftar.value = data.data
}

async function kembalikan(p) {
  pesan.value = ''
  galat.value = ''
  try {
    await http.post(`/peminjaman/${p.id}/kembali`)
    pesan.value = `Buku "${p.buku.judul}" berhasil dikembalikan.`
    await muat()
  } catch (e) {
    galat.value = e.response?.data?.message ?? 'Gagal mengembalikan buku.'
  }
}

onMounted(muat)
</script>

<template>
  <section>
    <h2>Pinjaman Saya</h2>
    <p v-if="pesan" class="ok">{{ pesan }}</p>
    <p v-if="galat" class="error">{{ galat }}</p>

    <table>
      <thead>
        <tr><th>Judul</th><th>Tanggal Pinjam</th><th>Jatuh Tempo</th><th>Status</th><th>Aksi</th></tr>
      </thead>
      <tbody>
        <tr v-for="p in daftar" :key="p.id">
          <td>{{ p.buku.judul }}</td>
          <td>{{ p.tanggal_pinjam }}</td>
          <td>{{ p.jatuh_tempo }}</td>
          <td>{{ p.dikembalikan_pada ? 'Dikembalikan' : 'Dipinjam' }}</td>
          <td><button v-if="!p.dikembalikan_pada" @click="kembalikan(p)">Kembalikan</button></td>
        </tr>
        <tr v-if="daftar.length === 0"><td colspan="5">Belum ada pinjaman.</td></tr>
      </tbody>
    </table>
  </section>
</template>
