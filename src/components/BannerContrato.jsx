import React from 'react';
import { ExternalLink } from 'lucide-react';
import { Ext } from '../router';
import { LINKS } from '../data/site';
import { VIGENCIA_NUEVAS } from '../data/planes';
import { imgResp } from '../imagenes';

// Banner del cambio de contrato por la CRT (sustituyó al IFT). Va debajo de los paquetes.
// marca 'comunicalo': firma en el portal de clientes. marca 'maxvision': identidad roja y atención por WhatsApp
// (MAXVISION no usa portal por ahora: el cliente acude a sucursal con su identificación). La renta no cambia en ninguna.

export default function BannerContrato({ marca = 'comunicalo' }) {
  const mx = marca === 'maxvision';
  return (
    <div className={`nv-aviso${mx ? ' nv-aviso--mx' : ''}`} id="nuevas-velocidades">
      <img
        {...imgResp(mx ? '/img/maxvision-aviso.webp' : '/img/hogar/nuevas-velocidades.webp', 'contenido')}
        alt="" className="nv-aviso-foto" loading="lazy" decoding="async"
      />
      <div className="nv-aviso-body">
        {mx ? (
          <>
            <span className="plan-nuevo-tag">Aviso a clientes · Trámite en sucursal</span>
            <p>
              <strong>¿Ya eres cliente MAXVISION? Actualiza tu contrato.</strong> El IFT dejó de existir y la CRT asumió sus funciones, así que por
              cumplimiento regulatorio todos los clientes de Otumba y Axapusco debemos actualizarlo. Es un trámite sencillo.
            </p>
            <p>
              <strong>Acude a tu sucursal MAXVISION y lleva tu identificación oficial</strong> para que actualicemos tu contrato.
            </p>
            <p className="nv-aviso-vigencia">*A partir del <strong>{VIGENCIA_NUEVAS}</strong> podrás actualizar tu contrato en sucursal.</p>
          </>
        ) : (
          <>
            <span className="plan-nuevo-tag">Mismo precio · mejor servicio</span>
            <p>
              <strong>¿Ya eres cliente? Actualiza tu contrato.</strong> El IFT dejó de existir y la CRT asumió sus funciones, así que por
              cumplimiento regulatorio todos los clientes, en todos los fraccionamientos, debemos actualizarlo. <strong>Tu renta no cambia.</strong>
            </p>
            <p>
              <strong>Estamos trabajando para mejorar el servicio de todos nuestros clientes.</strong> Entra a tu portal, valida si ya eres candidato a las nuevas velocidades y no olvides actualizar tu contrato para acceder a los beneficios que vienen.
            </p>
            <p className="nv-aviso-vigencia">*A partir del <strong>{VIGENCIA_NUEVAS}</strong> podrás firmar tu contrato nuevo y acceder a las nuevas velocidades.</p>
            <Ext href={LINKS.portalClientes} className="btn btn-accent btn-sm">
              Firmar en mi portal <ExternalLink size={14} />
            </Ext>
          </>
        )}
      </div>
    </div>
  );
}
