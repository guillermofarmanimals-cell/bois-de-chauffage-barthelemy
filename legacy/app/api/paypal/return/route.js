import { NextResponse } from "next/server";
import { capturePaypalOrder } from "../../../../lib/payments";
import { getOrder, updateOrder } from "../../../../lib/store";

export async function GET(request) {
  const orderId = request.nextUrl.searchParams.get("order");
  const token = request.nextUrl.searchParams.get("token");
  const origin = request.nextUrl.origin;
  try {
    if (!orderId || !token) throw new Error("Retour PayPal incomplet");
    const order = getOrder(orderId);
    if (!order) throw new Error("Commande introuvable");
    await capturePaypalOrder(token);
    updateOrder(orderId, { status: "payée", mode: "paypal" });
    return NextResponse.redirect(`${origin}/commande/confirmation?order=${orderId}&paid=1`);
  } catch {
    return NextResponse.redirect(`${origin}/commande?annule=1`);
  }
}
