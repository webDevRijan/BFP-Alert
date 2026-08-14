/* global firebase */
importScripts("https://www.gstatic.com/firebasejs/12.8.0/firebase-app-compat.js");
importScripts("https://www.gstatic.com/firebasejs/12.8.0/firebase-messaging-compat.js");
firebase.initializeApp({apiKey:"AIzaSyBirddOMm3MV5f6DrYfkSnsiazTjCrsZy8",authDomain:"bfp-alert-94443.firebaseapp.com",projectId:"bfp-alert-94443",storageBucket:"bfp-alert-94443.firebasestorage.app",messagingSenderId:"55602759732",appId:"1:55602759732:web:823a9d4835788361dc6261"});
const messaging=firebase.messaging();
messaging.onBackgroundMessage((payload)=>{const n=payload.notification||{},d=payload.data||{};self.registration.showNotification(n.title||d.title||"BFP-Alert",{body:n.body||d.body||"You have a new BFP-Alert notification.",icon:"/favicon.ico",badge:"/favicon.ico",tag:d.tag||"bfp-alert",data:{url:d.url||d.click_action||"/",...d}});});
self.addEventListener("notificationclick",(event)=>{event.notification.close();const url=event.notification?.data?.url||"/";event.waitUntil(clients.matchAll({type:"window",includeUncontrolled:true}).then((list)=>{for(const client of list){if("focus" in client){client.postMessage({type:"BFP_ALERT_NOTIFICATION_CLICK",url});return client.focus();}}return clients.openWindow?clients.openWindow(url):undefined;}));});
