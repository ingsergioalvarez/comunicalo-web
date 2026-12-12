// Oferta comercial resumida por marca para el volante (/volante) y la landing del asesor (/asesor).
// Los precios salen de planes.js, así que se actualizan solos si cambian las tarifas.
import {
  ZONAS_HOGAR, PRECIO_DESDE_HOGAR, PLANES_MAXICOM, PLANES_TRIPLE_PLAY, PLAN_TV, COBERTURA_MAXVISION, formatoPrecio,
} from './planes';

const minimo = (planes) => Math.min(...planes.map((p) => p.precio));
const megas = ZONAS_HOGAR.flatMap((z) => z.planes.map((p) => p.bajada));
const municipiosHogar = [...new Set(ZONAS_HOGAR.map((z) => z.nombre.split(' — ')[0].replace(' de Berriozábal', '').replace(' de Baz', '')))];

export const OFERTA_ASESOR = {
  hogar: {
    nombre: 'Comunícalo Hogar',
    logo: '/img/logo-comunicalo.png',
    foto: '/img/hogar-familia.webp',
    titulo: 'Internet y teléfono para tu casa',
    precio: PRECIO_DESDE_HOGAR,
    puntos: [
      `Internet de ${Math.min(...megas)} a ${Math.max(...megas)} Megas`,
      'Línea telefónica fija incluida',
      'Paquetes con TV en zonas seleccionadas',
      'Sin plazo forzoso',
    ],
    zonas: municipiosHogar.join(' · '),
    colores: ['#0B1E38', '#1F4BA5'],
    mensaje: (url) => `¡Hola! Te comparto los paquetes de internet y teléfono para tu casa de Comunícalo: desde ${formatoPrecio(PRECIO_DESDE_HOGAR)} al mes y sin plazo forzoso. Revisa los precios de tu zona y cotiza en un minuto aquí: ${url}`,
  },
  maxvision: {
    nombre: 'MAXVISION',
    logo: '/img/logo-maxvision.webp',
    foto: '/img/maxvision-familia.webp',
    titulo: 'Internet, teléfono y TV para tu casa',
    precio: Math.min(PLAN_TV.precio, minimo(PLANES_MAXICOM)),
    puntos: [
      `Internet + teléfono desde ${formatoPrecio(minimo(PLANES_MAXICOM))}`,
      `Internet + teléfono + TV desde ${formatoPrecio(minimo(PLANES_TRIPLE_PLAY))}`,
      `Solo TV: ${PLAN_TV.canales} canales por ${formatoPrecio(PLAN_TV.precio)}`,
      'Sin plazo forzoso',
    ],
    zonas: COBERTURA_MAXVISION.municipios.join(' y '),
    colores: ['#5C0A1E', '#D61F45'],
    mensaje: (url) => `¡Hola! Te comparto los paquetes de MAXVISION en ${COBERTURA_MAXVISION.municipios.join(' y ')}: internet, teléfono y TV para tu casa sin plazo forzoso. Conoce los precios y cotiza en un minuto aquí: ${url}`,
  },
};

// Marcas que vende el asesor ('hogar' | 'maxvision' | 'ambas') en el orden en que se muestran
export const marcasDeAsesor = (asesor) => (!asesor ? [] : asesor.marcas === 'ambas' ? ['hogar', 'maxvision'] : [asesor.marcas]);

// Enlace de la landing del asesor (lo que lleva el QR)
export const urlAsesor = (base, codigo, marca) => `${base}/asesor?a=${codigo}&m=${marca}`;
