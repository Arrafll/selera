<template>
  <SuperAdminLayout title="Daftar Restoran">
    <div class="flex items-center justify-between mb-6">
      <p class="text-sm text-gray-500">{{ restaurants.total }} restoran terdaftar</p>
      <Link :href="route('superadmin.restaurants.create')" class="bg-brand-700 hover:bg-brand-600 text-white text-sm font-semibold px-4 py-2 rounded-xl transition-colors">
        + Tambah Restoran
      </Link>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="bg-gray-50 text-left text-gray-500 text-xs uppercase tracking-wider">
              <th class="px-5 py-3">Nama</th>
              <th class="px-5 py-3">Slug</th>
              <th class="px-5 py-3">Status</th>
              <th class="px-5 py-3">Jumlah Order</th>
              <th class="px-5 py-3 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="restaurant in restaurants.data" :key="restaurant.id" class="hover:bg-gray-50 transition-colors">
              <td class="px-5 py-3 font-medium text-gray-800">{{ restaurant.name }}</td>
              <td class="px-5 py-3 text-gray-500 font-mono text-xs">{{ restaurant.slug }}</td>
              <td class="px-5 py-3">
                <span :class="['text-xs font-semibold px-3 py-1 rounded-full', restaurant.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600']">
                  {{ restaurant.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="px-5 py-3 text-gray-600">{{ restaurant.orders_count }}</td>
              <td class="px-5 py-3 text-center space-x-2 whitespace-nowrap">
                <Link :href="route('superadmin.restaurants.edit', restaurant.id)" class="inline-block py-2 px-3 border border-blue-300 text-blue-700 bg-blue-50 rounded-md text-sm font-medium hover:bg-blue-100 transition">
                  Edit
                </Link>
                <button @click="toggle(restaurant)" :class="['py-2 px-3 border rounded-md text-sm font-medium transition', restaurant.is_active ? 'border-red-300 text-red-600 hover:bg-red-50' : 'border-green-300 text-green-700 hover:bg-green-50']">
                  {{ restaurant.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
              </td>
            </tr>
            <tr v-if="restaurants.data.length === 0">
              <td colspan="5" class="px-5 py-10 text-center text-gray-400">Belum ada restoran.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="restaurants.last_page > 1" class="px-5 py-4 border-t border-gray-100 flex items-center justify-between text-sm">
        <p class="text-gray-500">Halaman {{ restaurants.current_page }} dari {{ restaurants.last_page }}</p>
        <div class="flex gap-2">
          <Link v-if="restaurants.prev_page_url" :href="restaurants.prev_page_url" class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">Sebelumnya</Link>
          <Link v-if="restaurants.next_page_url" :href="restaurants.next_page_url" class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50">Selanjutnya</Link>
        </div>
      </div>
    </div>
  </SuperAdminLayout>
</template>

<script setup>
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Swal from 'sweetalert2'
import SuperAdminLayout from '@/Layouts/SuperAdminLayout.vue'

defineProps({
  restaurants: { type: Object, required: true },
})

function toggle(restaurant) {
  const activate = !restaurant.is_active

  Swal.fire({
    title: `${activate ? 'Aktifkan' : 'Nonaktifkan'} ${restaurant.name}?`,
    text: activate
      ? 'Pelanggan bisa memesan lagi.'
      : 'Halaman publik dan QR akan menampilkan pesan tidak menerima pesanan.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: 'var(--brand-600)',
    confirmButtonText: 'Ya',
    cancelButtonText: 'Batal',
  }).then((result) => {
    if (result.isConfirmed) {
      router.patch(route('superadmin.restaurants.status', restaurant.id), { is_active: activate }, { preserveScroll: true })
    }
  })
}
</script>
