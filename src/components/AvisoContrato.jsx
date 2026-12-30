import React, { useEffect, useRef } from 'react';
import { X, Zap, ExternalLink, FilePen, Gauge, Wallet, Building2, IdCard, ShieldCheck, CalendarDays } from 'lucide-react';
import { LINKS } from '../data/site';
import { VIGENCIA_NUEVAS } from '../data/planes';
import { imgResp } from '../imagenes';

// Pop-up de /hogar: invita a TODOS los clientes (todos los fraccionamientos) a firmar su nuevo contrato
// en el portal. Contexto: las funciones del IFT pasaron a la CRT y los contratos anteriores se dieron de baja.
// La renta no cambia; en Tizayuca y Tolcayuca además suben las velocidades (PAQ/TV 150-250-500).
// Sale cada vez que se entra a /hogar (también al volver desde otra página). Si lo cierran,
// el mismo mensaje queda en el carrusel de "Clientes Hogar" (COMUNICADOS en data/comunicados.js).

export default function AvisoContrato({ onVerPlanes, marca = 'comunicalo' }) {
  const ref = useRef(null);
  const mx = marca === 'maxvision';

  useEffect(() => {
    // Se abre en cuanto se monta la página (sin espera)
    const d = ref.current;
    if (d && !d.open) d.showModal?.();
    return () => d?.close?.();
  }, []);

  const cerrar = () => ref.current?.close();

  return (
    <dialog
      ref={ref}
      className={`aviso-crt${mx ? ' aviso-crt--mx' : ''}`}
      aria-labelledby="aviso-crt-titulo"
      // Clic fuera de la tarjeta (en el fondo) cierra
      onClick={(e) => { if (e.target === e.currentTarget) cerrar(); }}
    >
      <div className="aviso-crt-card">
        <button type="button" className="aviso-crt-x" onClick={cerrar} aria-label="Cerrar aviso">
          <X size={18} />
        </button>

        <div className="aviso-crt-hero">
          <img
            {...imgResp(mx ? '/img/maxvision-aviso.webp' : '/img/hogar/nuevas-velocidades.webp', 'aviso')}
            alt={mx ? 'Familia conectada en casa con MAXVISION' : 'Mujer actualizando su contrato desde una tablet en su casa'}
            className="aviso-crt-foto" width={1000} height={400} decoding="async"
          />
          <div className="aviso-crt-sobre">
            {mx ? (
              <>
                <span className="plan-nuevo-tag">Aviso a clientes</span>
                <div className="aviso-crt-frase" aria-hidden="true">Tu contrato<br />al día</div>
              </>
            ) : (
              <>
                <span className="plan-nuevo-tag"><Zap size={12} aria-hidden="true" /> Mismo precio · mejor servicio</span>
                <div className="aviso-crt-velocidad" aria-hidden="true">
                  <span className="aviso-crt-unidad">Hasta</span>
                  <span className="aviso-crt-num">500</span>
                  <span className="aviso-crt-unidad">Megas</span>
                </div>
              </>
            )}
          </div>
        </div>

        <div className="aviso-crt-body">
          <span className="aviso-crt-para">Aviso para todos nuestros clientes</span>
          {mx ? (
            <>
              <h2 id="aviso-crt-titulo">Actualiza tu contrato MAXVISION en sucursal</h2>
              <p>
                El IFT dejó de existir y la <strong>Comisión Reguladora de Telecomunicaciones (CRT)</strong> asumió sus funciones. Por cumplimiento
                regulatorio, <strong>todos los clientes de Otumba y Axapusco</strong> deben actualizar su contrato.
              </p>
              <ul className="aviso-crt-puntos">
                <li><ShieldCheck size={18} aria-hidden="true" /><span><strong>Tu servicio en regla</strong> con la nueva regulación.</span></li>
                <li><Building2 size={18} aria-hidden="true" /><span><strong>Acude a tu sucursal MAXVISION</strong> para actualizarlo.</span></li>
                <li><IdCard size={18} aria-hidden="true" /><span><strong>Lleva tu identificación oficial</strong> para que podamos actualizar tu contrato.</span></li>
              </ul>
              <p className="aviso-crt-vigencia"><CalendarDays size={16} aria-hidden="true" /><span>*A partir del <strong>{VIGENCIA_NUEVAS}</strong> podrás actualizar tu contrato en sucursal.</span></p>
              <div className="aviso-crt-acciones">
                <button type="button" className="btn btn-mx" onClick={cerrar}>Entendido</button>
              </div>
            </>
          ) : (
            <>
              <h2 id="aviso-crt-titulo">Actualiza tu contrato: mismo precio, mejor servicio</h2>
              <p>
                El IFT dejó de existir y la <strong>Comisión Reguladora de Telecomunicaciones (CRT)</strong> asumió sus funciones. Por cumplimiento
                regulatorio, <strong>todos nuestros clientes, en todos los fraccionamientos</strong>, deben actualizar su contrato.
              </p>
              <ul className="aviso-crt-puntos">
                <li><Wallet size={18} aria-hidden="true" /><span><strong>Tu renta no cambia:</strong> pagas lo mismo de siempre.</span></li>
                <li><Gauge size={18} aria-hidden="true" /><span><strong>Estamos mejorando el servicio</strong> para todos nuestros clientes. En tu portal puedes validar si ya eres candidato a las nuevas velocidades.</span></li>
                <li><FilePen size={18} aria-hidden="true" /><span><strong>Actualízalo en minutos</strong>, en línea y sin ir a sucursal.</span></li>
              </ul>
              <p className="aviso-crt-cta-txt">No olvides actualizar tu contrato: es lo que te permitirá acceder a los beneficios que vienen.</p>
              <p className="aviso-crt-vigencia"><CalendarDays size={16} aria-hidden="true" /><span>*A partir del <strong>{VIGENCIA_NUEVAS}</strong> podrás firmar tu contrato nuevo y acceder a las nuevas velocidades.</span></p>
              <div className="aviso-crt-acciones">
                <a href={LINKS.portalClientes} target="_blank" rel="noopener noreferrer" className="btn btn-accent" onClick={cerrar}>
                  Ir a mi portal y firmar <ExternalLink size={16} />
                </a>
                <button type="button" className="btn btn-outline" onClick={() => { cerrar(); onVerPlanes?.(); }}>
                  Ver las nuevas velocidades
                </button>
              </div>
            </>
          )}
          <button type="button" className="aviso-crt-luego" onClick={cerrar}>Ahora no</button>
        </div>
      </div>
    </dialog>
  );
}
