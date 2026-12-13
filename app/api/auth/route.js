import { NextResponse } from "next/server";
import { createSession, destroySession, getUsers, hashPassword, saveUser, sessionUser, verifyPassword } from "../../../lib/store";

function tokenFrom(request) {
  return request.cookies.get("tb_session")?.value;
}

export async function GET(request) {
  const user = sessionUser(tokenFrom(request));
  if (!user) return NextResponse.json({ user: null });
  return NextResponse.json({ user: { email: user.email, name: user.name } });
}

export async function POST(request) {
  const body = await request.json();
  const action = body.action;
  if (action === "logout") {
    destroySession(tokenFrom(request));
    const res = NextResponse.json({ ok: true });
    res.cookies.set("tb_session", "", { httpOnly: true, path: "/", maxAge: 0 });
    return res;
  }
  if (action === "register") {
    const email = String(body.email || "").toLowerCase().trim();
    if (!email || !body.password || String(body.password).length < 6 || !body.name) {
      return NextResponse.json({ error: "Indiquez un nom, un e-mail et un mot de passe d'au moins 6 caractères." }, { status: 400 });
    }
    if (getUsers().some((u) => u.email === email)) {
      return NextResponse.json({ error: "Un compte existe déjà avec cet e-mail." }, { status: 400 });
    }
    saveUser({ email, name: body.name, password: hashPassword(body.password), createdAt: new Date().toISOString() });
    const token = createSession(email);
    const res = NextResponse.json({ user: { email, name: body.name } });
    res.cookies.set("tb_session", token, { httpOnly: true, sameSite: "lax", path: "/" });
    return res;
  }
  if (action === "forgot") {
    return NextResponse.json({
      message: "En mode démonstration, aucun e-mail n'est envoyé. Le compte de démonstration est demo@boutique-biomasse.fr / demo1234. Branchez SMTP_HOST pour activer la réinitialisation.",
    });
  }
  const email = String(body.email || "").toLowerCase().trim();
  const user = getUsers().find((u) => u.email === email);
  if (!user || !verifyPassword(body.password || "", user.password)) {
    return NextResponse.json({ error: "E-mail ou mot de passe incorrect." }, { status: 401 });
  }
  const token = createSession(email);
  const res = NextResponse.json({ user: { email: user.email, name: user.name } });
  res.cookies.set("tb_session", token, { httpOnly: true, sameSite: "lax", path: "/" });
  return res;
}
