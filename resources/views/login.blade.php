
text/x-generic login.blade.php ( HTML document, ASCII text )
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Abhhyam Marketing !</title>
    <!-- plugins:css -->
    <link rel="stylesheet" href="{{asset('assets/vendors/mdi/css/materialdesignicons.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/vendors/flag-icon-css/css/flag-icon.min.css')}}">
    <link rel="stylesheet" href="{{asset('assets/vendors/css/vendor.bundle.base.css')}}">
    <!-- endinject -->
    <!-- Plugin css for this page -->
    <!-- End plugin css for this page -->
    <!-- inject:css -->
    <!-- endinject -->
    <!-- Layout styles -->
    <link rel="stylesheet" href="{{asset('assets/css/demo_1/style.css')}}">
    <!-- End layout styles -->
    <link rel="shortcut icon" href="{{asset('assets/img/avi-favi.jpg')}}" />
    <link href="{{asset('assets/css/toast.css')}}" rel="stylesheet" />
    <link href="{{asset('assets/css/loader.css')}}" rel="stylesheet" />

</head>
<body>

<div class="container-scroller">
    <div class="loading">Loading&#8230;</div>
    <div class="container-fluid page-body-wrapper full-page-wrapper">
        <div class="content-wrapper d-flex align-items-stretch auth auth-img-bg">
            <div class="row flex-grow">
                <div class="col-lg-6 d-flex align-items-center justify-content-center">
                    <div class="auth-form-transparent text-left p-3">
                        <div class="brand-logo">
                            <img src="{{asset('assets/img/avi-logo.png')}}" alt="logo">
                        </div>
                        <h4>Welcome back!</h4>
                        <h6 class="font-weight-light">Happy to see you again!</h6>
                        <form class="pt-3 submit_login" action="#" method="post">
                            <div class="form-group">
                                <label for="exampleInputEmail">Username</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                    <span class="input-group-text bg-transparent border-right-0">
                                      <i class="mdi mdi-account-outline text-primary"></i>
                                    </span>
                                    </div>
                                    <input type="email" class="form-control form-control border-left-0" id="" name="email" placeholder="Username" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="exampleInputPassword">Password</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                        <span class="input-group-text bg-transparent border-right-0">
                                          <i class="mdi mdi-lock-outline text-primary"></i>
                                        </span>
                                    </div>
                                    <input type="password" class="form-control form-control border-left-0" id="exampleInputPassword" name="password" placeholder="Password" required>
                                </div>
                            </div>
                            <div class="my-2 d-flex justify-content-between align-items-center">
{{--
--}}
                                <a href="{{route('admin.forgot_password')}}" class="auth-link text-black">Forgot password?</a>
                            </div>
                            <div class="my-3">
                                <button type="submit" class="btn  btn-primary"><i class="mdi mdi-loading" id="spin"></i> LOGIN  </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6 login-half-bg d-flex flex-row">
                    <p class="text-white font-weight-semibold text-center flex-grow align-self-end">Copyright &copy; 2024 All rights reserved.</p>
                </div>
            </div>
        </div>
        <!-- content-wrapper ends -->
    </div>
    <!-- page-body-wrapper ends -->
</div>
<!-- container-scroller -->
<!-- plugins:js -->
<script src="{{asset('assets/vendors/js/vendor.bundle.base.js')}}"></script>
<!-- endinject -->
<!-- Plugin js for this page -->
<!-- End plugin js for this page -->
<!-- inject:js -->
<script  type="text/javascript"  src="{{asset('assets/js/toast.js')}}"></script>
<script>
    $(function (){
        $('#spin').hide();
        $('.loading').hide();
        $('.login-button').prop('disabled', false)

        // $(function(e) {
        //success toast
        var options = {
            autoClose: true,
            progressBar: true,
            enableSounds: true,
            sounds: {
                info: "{{asset('assets/info.mp3')}}",
// path to sound for successfull message:
                success: "{{asset('assets/success.mp3')}}",
// path to sound for warn message:
                warning: "{{asset('assets/warning.mp3')}}",
// path to sound for error message:
                error: "{{asset('assets/error.mp3')}}",
            },
        };
        var toast = new Toasty(options);
        toast.configure(options);
        // });


        $('.submit_login').on('submit', function(e){
            e.preventDefault()
            let fd = new FormData(this)
            fd.append('_token',"{{ csrf_token() }}");
            $.ajax({
                url: "{{ route('admin.login_submit') }}",
                type:"POST",
                data: fd,
                dataType: 'json',
                processData: false,
                contentType: false,
                beforeSend: function () {
                    $('#login-button').prop('disabled', true);
                    $('#spin').show();
                },
                success:function(result){
                    console.log(result)
                    if(result.status)
                    {
                        toast.success(result.msg);
                        setTimeout(function(){
                            window.location.href = result.location;
                        }, 500);
                    }
                    else
                    {
                        toast.error(result.msg);
                    }
                },
                complete: function () {
                    $("#spin").hide();
                    $('#login-button').prop('disabled', false);
                },
                error: function(jqXHR, exception) {
                    $("#spin").hide();
                    $('#login-button').prop('disabled', false);
                    console.log(jqXHR.responseText);
                }
            });
        })
    });
</script>
<!-- endinject -->
</body>
</html>