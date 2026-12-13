"use client";

import { useEffect, useState } from "react";
import Link from "next/link";

export default function CookieBanner() {
  const [show, setShow] = useState(false);
  useEffect(() => {
    setShow(localStorage.getItem("tb-cookies") !== "1");
  }, []);
  if (!show) return null;
  return (
    <div className="cookie" role="dialog" aria-label="Cookies">
      <p style={{ margin: 0 }}>
        Nous utilisons un cookie technique pour le panier et, si vous l'acceptez, la mémorisation de ce choix.
        Consultez la <Link href="/info/cookies">politique de cookies</Link>.
      </p>
      <button
        className="btn"
        onClick={() => {
          localStorage.setItem("tb-cookies", "1");
          setShow(false);
        }}
      >
        Accepter
      </button>
    </div>
  );
}
