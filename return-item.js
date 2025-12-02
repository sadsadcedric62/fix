document.addEventListener("DOMContentLoaded", function() {

    document.querySelectorAll(".return-btn-issued").forEach(btn => {
        btn.addEventListener("click", function () {

            let id = this.getAttribute("data-id");

            Swal.fire({
                title: "Return Item?",
                text: "Are you sure you want to return this item?",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, return it"
            }).then((result) => {

                if (result.isConfirmed) {

                    fetch(`/issued/return/${id}`, {
                        method: "POST",
                        headers: {
                            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                            "Accept": "application/json",
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify({})
                    })
                    .then(res => {
                        if (!res.ok) throw new Error("Network response not ok");
                        return res.json();
                    })
                    .then(data => {

                        Swal.fire({
                            title: "Success!",
                            text: "Item has been returned successfully.",
                            icon: "success",
                            timer: 1800,
                            showConfirmButton: false
                        });

                        setTimeout(() => {
                            location.reload();
                        }, 1500);

                    })
                    .catch(err => {
                        Swal.fire(
                            "Error",
                            "Something went wrong, try again.",
                            "error"
                        );
                        console.error(err);
                    });
                }

            });

        });
    });

});
