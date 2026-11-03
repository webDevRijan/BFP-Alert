import Echo from "laravel-echo";
import Pusher from "pusher-js";
import api from "../services/api";
let instance=null;
export function realtimeConfigured(){return Boolean(import.meta.env.VITE_REVERB_APP_KEY&&import.meta.env.VITE_REVERB_HOST&&import.meta.env.VITE_REVERB_PORT);}
export function getEcho(){
 if(instance)return instance;if(!realtimeConfigured())return null;window.Pusher=Pusher;
 instance=new Echo({broadcaster:"reverb",key:import.meta.env.VITE_REVERB_APP_KEY,wsHost:import.meta.env.VITE_REVERB_HOST,wsPort:Number(import.meta.env.VITE_REVERB_PORT||8080),wssPort:Number(import.meta.env.VITE_REVERB_PORT||443),forceTLS:(import.meta.env.VITE_REVERB_SCHEME||"http")==="https",enabledTransports:["ws","wss"],authorizer:(channel)=>({authorize:async(socketId,callback)=>{try{const response=await api.post("/broadcasting/auth",{socket_id:socketId,channel_name:channel.name});callback(false,response.data);}catch(error){callback(true,error);}}})});
 return instance;
}
let operationsSubscriberCount=0;
export function subscribeOperations(callbacks={}){
 const echo=getEcho();
 if(!echo)return()=>{};
 const c=echo.private("bfp.operations");
 const listeners=[];
 if(callbacks.onReport){c.listen(".report.updated",callbacks.onReport);listeners.push([".report.updated",callbacks.onReport]);}
 if(callbacks.onIncident){c.listen(".incident.updated",callbacks.onIncident);listeners.push([".incident.updated",callbacks.onIncident]);}
 operationsSubscriberCount+=1;
 let active=true;
 return()=>{
  if(!active)return;
  active=false;
  listeners.forEach(([event,callback])=>c.stopListening(event,callback));
  operationsSubscriberCount=Math.max(0,operationsSubscriberCount-1);
  if(operationsSubscriberCount===0)echo.leave("bfp.operations");
 };
}
export function subscribePublicIncidents(callback){const echo=getEcho();if(!echo)return()=>{};echo.channel("public-incidents").listen(".incident.public-updated",callback);return()=>echo.leave("public-incidents");}
export function subscribeUser(userId,callbacks={}){const echo=getEcho();if(!echo||!userId)return()=>{};const c=echo.private(`user.${userId}`);if(callbacks.onNotification)c.listen(".notification.created",callbacks.onNotification);return()=>echo.leave(`user.${userId}`);}
