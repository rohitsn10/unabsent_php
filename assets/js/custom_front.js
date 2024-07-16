/* Notification alerts start*/
function setNotify(type, message) {
    $("body").overhang({
        type: type,
        message: message,
        duration: 4,
        html: true,
    });
}
/* Notification alerts end*/