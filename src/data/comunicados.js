import { LINKS } from './site';

// Carrusel de la sección "Clientes Hogar" (página Hogar).
// Las dos primeras tarjetas invitan a usar el chatbot de WhatsApp. Para publicar un
// comunicado importante agrégalo a COMUNICADOS; se inserta al inicio del carrusel.
//
// Campos de cada tarjeta:
//   id        identificador único
//   etiqueta  texto corto arriba del título (p. ej. 'Aviso importante')
//   titulo    encabezado
//   texto     descripción breve (1 o 2 renglones)
//   imagen    ruta en /public, sin texto en la imagen (1600 × 900 recomendado)
//   imagenPos (opcional) encuadre de la foto si no es 16:9, p. ej. '80% center'
//   cta       { label, wa }   → abre el chatbot con ese mensaje
//             { label, href } → enlace externo
//   puntos    (opcional) lista corta de lo que puede hacer el cliente

export const COMUNICADOS = [
  // Mismo mensaje que el pop-up de /hogar (AvisoContrato), por si el cliente lo cerró
  {
    id: 'nuevo-contrato-crt',
    etiqueta: 'Aviso para todos nuestros clientes',
    titulo: 'Actualiza tu contrato: mismo precio, mejor servicio',
    texto: 'El IFT dejó de existir y la CRT asumió sus funciones: por cumplimiento regulatorio, todos actualizamos contrato (a partir del 4 de enero de 2027). Valida en tu portal si ya eres candidato a nuevas velocidades, vigentes a partir del 4 de enero de 2027.',
    imagen: '/img/hogar/nuevas-velocidades.webp',
    imagenPos: '80% center',
    puntos: ['Tu renta no cambia', 'Valida tu velocidad en el portal', 'Actualízalo en línea, sin ir a sucursal'],
    cta: { label: 'Ir a mi portal y firmar', href: LINKS.portalClientes },
  },
  // {
  //   id: 'mantenimiento-noviembre',
  //   etiqueta: 'Aviso importante',
  //   titulo: 'Mantenimiento programado en Tizayuca',
  //   texto: 'El 15 de noviembre de 2:00 a 5:00 h podrías notar intermitencias en tu servicio.',
  //   imagen: '/img/hogar/comunicado-mantenimiento.webp',
  // },
];

export const SLIDES_CHATBOT = [
  {
    id: 'chatbot-atencion',
    etiqueta: 'Chatbot Comunícalo · 24/7',
    titulo: 'Resuelve sin esperar en línea',
    texto: 'Escríbele a nuestro asistente por WhatsApp a cualquier hora.',
    imagen: '/img/hogar/chatbot-atencion.webp',
    puntos: ['Levanta aclaraciones', 'Registra quejas', 'Da seguimiento a tu folio'],
    cta: { label: 'Abrir chatbot', wa: 'Hola, quiero levantar una aclaración o queja.' },
  },
  {
    id: 'chatbot-cuenta',
    etiqueta: 'Chatbot Comunícalo · 24/7',
    titulo: 'Tu cuenta en un mensaje',
    texto: 'Paga tu servicio y consulta tu información sin salir de WhatsApp.',
    imagen: '/img/hogar/chatbot-cuenta.webp',
    puntos: ['Paga tu servicio', 'Conoce tu saldo', 'Recibe tu estado de cuenta'],
    cta: { label: 'Consultar mi cuenta', wa: 'Hola, quiero consultar mi saldo y estado de cuenta.' },
  },
];
