import React from 'react';
import { CheckCircle2, CreditCard, ShieldCheck } from 'lucide-react';
import { Ext } from '../router';
import { LINKS } from '../data/site';
import { imgResp } from '../imagenes';

const PUNTOS = [
  'Pago con tarjeta de crédito o débito',
  'Consulta tu saldo e historial de pagos',
  'Descarga tu estado de cuenta',
  'Levanta aclaraciones y solicita devoluciones',
];

// Banner horizontal del portal de pagos: foto a un lado (arriba en celular) y texto con botón al otro
export default function BannerPortalPagos({ titulo = 'Paga y administra tu cuenta', texto = 'Paga con tarjeta de crédito o débito desde nuestras pasarelas seguras y lleva el control de tu servicio.' }) {
  return (
    <article className="pp-banner">
      <div className="pp-banner-foto">
        <img {...imgResp('/img/hogar/portal-pagos.webp', 'contenido')} alt="" width={1024} height={765} loading="lazy" decoding="async" onError={(e) => { e.currentTarget.style.display = 'none'; }} />
      </div>
      <div className="pp-banner-body">
        <span className="cli-etiqueta"><ShieldCheck size={14} aria-hidden="true" /> Portal de pagos en línea</span>
        <h3 className="h2">{titulo}</h3>
        <p>{texto}</p>
        <ul className="pp-banner-puntos">
          {PUNTOS.map((p) => <li key={p}><CheckCircle2 size={16} aria-hidden="true" /> {p}</li>)}
        </ul>
        <Ext href={LINKS.pagos} className="btn btn-accent btn-lg"><CreditCard size={18} /> Pagar mi servicio</Ext>
      </div>
    </article>
  );
}
