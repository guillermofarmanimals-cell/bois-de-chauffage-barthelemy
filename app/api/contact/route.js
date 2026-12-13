import { NextResponse } from "next/server";
import { saveMessage } from "../../../lib/store";

export async function POST(request) {
  const body = await request.json();
  if (!body.name || !body.email || !body.message) {
    return NextResponse.json({ error: "Le nom, l'e-mail et le message sont obligatoires." }, { status: 400 });
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(body.email)) {
    return NextResponse.json({ error: "L'adresse e-mail n'est pas valide." }, { status: 400 });
  }
  saveMessage({
    name: body.name,
    email: body.email,
    phone: body.phone || "",
    message: body.message,
    createdAt: new Date().toISOString(),
  });
  return NextResponse.json({
    ok: true,
    message: process.env.SMTP_HOST
      ? "Message envoyé. Nous vous répondrons rapidement."
      : "Message enregistré. L'envoi d'e-mail n'est pas configuré (SMTP_HOST) : le service client le retrouvera dans data/messages.json.",
  });
}
