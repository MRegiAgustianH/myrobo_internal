import './bootstrap';

import Alpine from 'alpinejs';

import Swal from 'sweetalert2';

import { sidebar } from './sidebar';

window.Swal = Swal;

window.Alpine = Alpine;

Alpine.data('sidebar', sidebar);

Alpine.start();

import './grafik';
import './konfirmasi';
import './tabel-hp';
