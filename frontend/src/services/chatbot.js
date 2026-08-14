import api from "./api";

export async function sendChatMessage({
  message,
  conversationId = null,
  language = null,
}) {
  const { data } = await api.post("/chatbot/message", {
    message,
    conversation_id: conversationId,
    language,
  });

  return data;
}
