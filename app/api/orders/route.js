import { NextResponse } from "next/server";
import { getOrder, ordersFor, sessionUser } from "../../../lib/store";

export async function GET(request) {
  const id = request.nextUrl.searchParams.get("id");
  const email = request.nextUrl.searchParams.get("email");
  if (id) {
    const order = getOrder(id);
    if (!order) return NextResponse.json({ error: "Commande introuvable" }, { status: 404 });
    const user = sessionUser(request.cookies.get("tb_session")?.value);
    const emailOk = email && order.email === email.toLowerCase();
    const sessionOk = user && user.email === order.email;
    if (!emailOk && !sessionOk) {
      return NextResponse.json({ error: "Indiquez l'e-mail de la commande." }, { status: 403 });
    }
    return NextResponse.json({ order });
  }
  const user = sessionUser(request.cookies.get("tb_session")?.value);
  if (!user) return NextResponse.json({ orders: [] });
  return NextResponse.json({
    orders: ordersFor(user.email).map((o) => ({
      id: o.id,
      createdAt: o.createdAt,
      total: o.total,
      status: o.status,
      payment: o.payment,
    })),
  });
}
