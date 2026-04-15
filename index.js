function sendMail(){
    var params = {
        name: document.getElementById("phone").value ,
        email: document.getElementById("email").value ,
        message: document.getElementById("message").value ,
    }

const serviceID = "service_p0ckvmf";
const templateID = "template_gtikwyj"

emailjs.send(serviceID,templateID,params)
.then(
      res=>{
        document.getElementById("phone").value = "";
        document.getElementById("email").value = "";
        document.getElementById("message").value = "";
        console.log(res);
        alert("send sucessfully");
})
.catch(err=>console.log(err));
}